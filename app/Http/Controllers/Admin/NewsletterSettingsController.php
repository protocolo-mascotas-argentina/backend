<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NewsletterAudience;
use App\Http\Controllers\Controller;
use App\Services\Newsletter\MailerLiteClient;
use App\Services\Newsletter\MailerLiteException;
use App\Settings\NewsletterSettings;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Maps each newsletter audience to a MailerLite group. Group ids are picked
 * from the live account listing rather than typed into .env: no typos, and the
 * mapping can be re-pointed without a deploy.
 */
class NewsletterSettingsController extends Controller
{
    public function __construct(private readonly MailerLiteClient $client) {}

    public function index(Request $request, NewsletterSettings $settings): View
    {
        $this->authorize('system');

        $groups = [];
        $error = null;

        try {
            $groups = $this->client->groups(fresh: $request->boolean('refresh'));
        } catch (MailerLiteException $exception) {
            $error = $exception->getMessage();
        } catch (RequestException $exception) {
            $error = 'No se pudo consultar MailerLite: '.$exception->getMessage();
        }

        return view('admin.newsletter.index', [
            'settings' => $settings,
            'groups' => $groups,
            'groupOptions' => collect($groups)
                ->mapWithKeys(fn (array $group): array => [
                    $group['id'] => $group['name'].' ('.$group['total'].' suscriptos · id '.$group['id'].')',
                ])
                ->all(),
            'audiences' => NewsletterAudience::cases(),
            'connectionError' => $error,
            'isConfigured' => $this->client->isConfigured(),
        ]);
    }

    public function update(Request $request, NewsletterSettings $settings): RedirectResponse
    {
        $this->authorize('system');

        $groupIds = collect($this->safeGroups())->pluck('id')->all();

        $rules = ['enabled' => ['nullable', 'boolean']];

        foreach (NewsletterAudience::cases() as $audience) {
            $rules['groups.'.$audience->value] = $groupIds === []
                ? ['nullable', 'string', 'max:64']
                : ['nullable', 'string', Rule::in($groupIds)];
        }

        $validated = $request->validate($rules, [
            'groups.*.in' => 'El grupo elegido ya no existe en MailerLite.',
        ]);

        $previous = $this->currentMapping($settings);

        $settings->enabled = (bool) ($validated['enabled'] ?? false);

        foreach (NewsletterAudience::cases() as $audience) {
            $value = $validated['groups'][$audience->value] ?? null;
            $settings->{$audience->settingProperty()} = filled($value) ? (string) $value : null;
        }

        $settings->save();

        activity()
            ->causedBy(auth()->user())
            ->withProperties([
                'from' => $previous,
                'to' => $this->currentMapping($settings),
            ])
            ->log('Actualizó la configuración de boletines de MailerLite');

        return redirect()
            ->route('admin.newsletter.index')
            ->with('success', 'Configuración de boletines actualizada.');
    }

    /**
     * The group list is only used to validate the submitted ids; a MailerLite
     * outage must not block saving the kill switch.
     *
     * @return array<int, array{id: string, name: string, total: int}>
     */
    private function safeGroups(): array
    {
        try {
            return $this->client->groups();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function currentMapping(NewsletterSettings $settings): array
    {
        $mapping = ['enabled' => $settings->enabled];

        foreach (NewsletterAudience::cases() as $audience) {
            $mapping[$audience->value] = $settings->groupIdFor($audience);
        }

        return $mapping;
    }
}
