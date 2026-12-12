<?php

namespace App\Http\Controllers;

use App\Enums\FormFunnelStage;
use App\Enums\PetPostKind;
use App\Http\Requests\QuickPostRequest;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostDraft;
use App\Models\User;
use App\Services\Forms\FormFunnel;
use App\Services\QuickPost\QuickPostAccount;
use App\Services\QuickPost\QuickPostDrafts;
use App\Services\QuickPost\QuickPostPublisher;
use App\Services\QuickPost\QuickPostReview;
use App\Services\QuickPost\UnverifiedPosts;
use App\Settings\QuickPostSettings;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use App\Utils\Instagram\InstagramHandle;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * The quick lost or found post: one page, open to guests, published in a
 * minute. A guest gets the account on the same page; with
 * {@see QuickPostSettings::$publishBeforeVerify} on, the post goes out before
 * the e-mail is confirmed ({@see UnverifiedPosts}).
 * It writes the same form submission the wizard does, so nothing downstream
 * changes.
 */
class QuickPostController extends Controller
{
    /**
     * Species as they read in the address.
     *
     * @var array<string, Species>
     */
    public const SPECIES = ['perro' => Species::DOG, 'gato' => Species::CAT];

    /**
     * The step-by-step wizard for each form, kept for whoever prefers it.
     *
     * @var array<string, string>
     */
    private const WIZARD_ROUTES = [
        'LD' => 'lost-dogs.create',
        'LC' => 'lost-cats.create',
        'FD' => 'found-dogs.create',
        'FC' => 'found-cats.create',
    ];

    public function __construct(
        private QuickPostDrafts $drafts,
        private QuickPostSettings $settings,
    ) {}

    public function choose(string $kind): View
    {
        $postKind = PetPostKind::from($kind);

        return view('quick-post.choose', ['kind' => $postKind, 'isLost' => $postKind === PetPostKind::Lost]);
    }

    public function create(Request $request, string $species): View
    {
        $postKind = PetPostKind::from((string) $request->route('kind'));
        $formType = $this->formType($postKind, $species);
        $draft = $this->drafts->open($request, $formType);
        $values = (array) $draft->payload;

        return view('quick-post.form', [
            'kind' => $postKind,
            'isLost' => $postKind === PetPostKind::Lost,
            'isDog' => self::SPECIES[$species] === Species::DOG,
            'species' => $species,
            'draft' => $draft,
            'values' => $values,
            'initialDate' => $this->initialDate($request->old('year') ? (array) $request->old() : $values),
            'wizardUrl' => route('quick-post.'.$postKind->value.'.wizard', ['species' => $species]),
            'duplicateUrl' => session('duplicate_url'),
            'mapsKey' => config('services.google.apikey-js'),
            'pin' => [
                'lat' => $request->old('location_lat', $values['location_lat'] ?? null),
                'lng' => $request->old('location_lng', $values['location_lng'] ?? null),
            ],
            'withStreet' => filled($request->old('location_street', $values['location_street'] ?? null)),
            'provinces' => array_keys((array) config('biz.geo.states')),
            'isGuest' => $request->user() === null,
            'stagedPhotos' => $this->stagedPhotos($draft),
            'knownPhone' => $request->user()?->phone ?? $draft->confirmedPhone(),
            'knownInstagram' => $this->knownInstagram($request->user()),
            'recaptcha' => $request->user() === null && config('recaptcha.enabled'),
        ]);
    }

    public function store(QuickPostRequest $request, QuickPostPublisher $publisher, QuickPostReview $review, QuickPostAccount $account, FormFunnel $funnel, string $species): RedirectResponse|JsonResponse
    {
        return $this->reply($request, $this->publish($request, $publisher, $review, $account, $funnel, $species));
    }

    private function publish(QuickPostRequest $request, QuickPostPublisher $publisher, QuickPostReview $review, QuickPostAccount $account, FormFunnel $funnel, string $species): RedirectResponse
    {
        $postKind = $request->kind();
        $kind = $postKind->value;
        $draft = $this->drafts->current($request, $this->formType($postKind, $species));

        if ($draft === null || $draft->event_id !== $request->validated('event_id')) {
            return redirect()
                ->route('quick-post.'.$kind.'.create', ['species' => $species])
                ->withErrors(['quick_post' => 'El formulario venció. Revisá los datos y volvé a enviarlo.']);
        }

        $user = $request->user();
        $this->drafts->fill($draft, $request->draftPayload(), $user);

        if ($request->wantsGoogle()) {
            $funnel->record($draft->event_id, FormFunnelStage::SentToAuth);
            $request->session()->put('url.intended', route('quick-post.'.$kind.'.resume'));

            return redirect()->route('auth.google');
        }

        $user ??= $account->signIn($request, $draft);

        return $this->finish($request, $draft->refresh(), $user, $publisher, $review, $species);
    }

    /**
     * The draft is filled and the account is there: ask about a likely repeat
     * once, then publish. Without the e-mail confirmed (and the switch off)
     * the draft waits for it.
     */
    private function finish(Request $request, PostDraft $draft, User $user, QuickPostPublisher $publisher, QuickPostReview $review, string $species): RedirectResponse
    {
        $kind = $draft->kind()->value;

        if (! $user->hasVerifiedEmail() && ! $this->settings->publishBeforeVerify) {
            $request->session()->put('url.intended', route('quick-post.'.$kind.'.resume'));

            return redirect()->route('verification.notice');
        }

        $duplicate = $review->duplicateOf($draft);

        if ($duplicate !== null) {
            return redirect()
                ->route('quick-post.'.$kind.'.create', ['species' => $species])
                ->with('duplicate_url', route('pet.profile', ['pet' => $duplicate->petable]));
        }

        $submission = $publisher->publish($draft, $user, $request);

        return redirect()->route('submissions.complete', ['token' => $submission->event_id]);
    }

    /**
     * The form sends itself in the background: a redirect becomes the address
     * to go to, with anything it flashed waiting for that page.
     */
    private function reply(Request $request, RedirectResponse $redirect): RedirectResponse|JsonResponse
    {
        if (! $request->expectsJson()) {
            return $redirect;
        }

        return response()->json(['redirect' => $redirect->getTargetUrl()]);
    }

    /**
     * The "prefiero el formulario completo" link: counted, then off to the
     * wizard, which the switch would otherwise send straight back here.
     */
    public function wizard(Request $request, FormFunnel $funnel, string $species): RedirectResponse
    {
        $postKind = PetPostKind::from((string) $request->route('kind'));
        $formType = $this->formType($postKind, $species);
        $draft = $this->drafts->current($request, $formType);

        if ($draft !== null) {
            $funnel->record($draft->event_id, FormFunnelStage::ToWizard);
        }

        return redirect()->route(self::WIZARD_ROUTES[$formType->value], ['completo' => 1]);
    }

    /**
     * Where a family lands once their account is ready (back from Google, the
     * login page or the verification link): the draft they filled publishes
     * by itself. Anything that still needs them sends them back to the form.
     */
    public function resume(Request $request, QuickPostPublisher $publisher, QuickPostReview $review, string $kind): RedirectResponse
    {
        $postKind = PetPostKind::from($kind);
        $draft = $this->drafts->awaitingPublication($request->user());

        if ($draft === null || $draft->kind() !== $postKind) {
            return redirect()->route('quick-post.'.$kind);
        }

        $species = (string) array_search($draft->species(), self::SPECIES, true);

        try {
            return $this->finish($request, $draft, $request->user(), $publisher, $review, $species);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('quick-post.'.$kind.'.create', ['species' => $species])
                ->withErrors($exception->errors());
        }
    }

    /**
     * The date the form shows as chosen: what was just sent back with an
     * error, or what the draft holds.
     *
     * @param  array<string, mixed>  $values
     */
    private function initialDate(array $values): ?string
    {
        if (! isset($values['year'], $values['month'], $values['day'])) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $values['year'], $values['month'], $values['day']);
    }

    private function formType(PetPostKind $kind, string $species): FormType
    {
        $base = $kind === PetPostKind::Found ? FormType::FOUND_DOG : FormType::LOST_DOG;

        return $base->forSpecies(self::SPECIES[$species]) ?? $base;
    }

    /**
     * The photos already uploaded under the draft, so a page shown again
     * after a validation error still carries them.
     *
     * @return list<array{name: string, url: string}>
     */
    private function stagedPhotos(PostDraft $draft): array
    {
        $disk = Storage::disk('public');

        return collect($disk->files('uploads/'.$draft->event_id))
            ->filter(fn (string $path) => (bool) preg_match('/^photo_[a-f0-9]{32}\.jpg$/', basename($path)))
            ->map(fn (string $path) => ['name' => basename($path), 'url' => $disk->url($path)])
            ->values()
            ->all();
    }

    /**
     * The Instagram account this person gave on an earlier post, to save
     * them typing it again.
     */
    private function knownInstagram(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        $handle = Contact::query()
            ->whereNotNull('instagram')
            ->where('instagram', '!=', '')
            ->where(fn ($query) => $query
                ->whereIn('id', LostPet::query()->where('user_id', $user->id)->select('contact_id'))
                ->orWhereIn('id', FoundPet::query()->where('user_id', $user->id)->select('contact_id')))
            ->latest('id')
            ->value('instagram');

        return InstagramHandle::normalize(is_string($handle) ? $handle : null);
    }
}
