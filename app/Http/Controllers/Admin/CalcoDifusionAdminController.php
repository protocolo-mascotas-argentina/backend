<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CalcoVenueType;
use App\Http\Controllers\Controller;
use App\Models\CalcoDifusor;
use App\Models\CalcoVenue;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Who takes calcos to which area, and the shops registered as showing one.
 * There is no queue: shops are saved as they come, and staff thank them on
 * social media, hide or delete afterwards.
 */
class CalcoDifusionAdminController extends Controller
{
    private const int PER_PAGE = 30;

    public function index(Request $request): View
    {
        $view = $request->query('vista') === 'difusores' ? 'difusores' : 'locales';

        return view('admin.calcos.difusion', [
            'view' => $view,
            'filters' => $request->only(['ciudad', 'tipo', 'estado', 'necesita']),
            'types' => CalcoVenueType::cases(),
            'venues' => $view === 'locales' ? $this->venues($request) : null,
            'difusores' => $view === 'difusores' ? $this->difusores($request) : null,
            'duplicateKeys' => CalcoVenue::query()->select('dedupe_key')->groupBy('dedupe_key')->havingRaw('count(*) > 1')->pluck('dedupe_key')->flip(),
            'counts' => [
                'locales' => CalcoVenue::query()->count(),
                'pendientes' => CalcoVenue::query()->visible()->whereNull('thanked_at')->count(),
                'difusores' => CalcoDifusor::query()->count(),
                'necesitan' => CalcoDifusor::query()->where('needs_calcos', true)->count(),
            ],
        ]);
    }

    public function thank(Request $request, CalcoVenue $calcoVenue): RedirectResponse
    {
        $thanked = $calcoVenue->thanked_at === null;

        $calcoVenue->forceFill([
            'thanked_at' => $thanked ? now() : null,
            'thanked_by' => $thanked ? $request->user()->id : null,
        ])->save();

        return back()->with('success', $thanked ? "Marcado como agradecido: {$calcoVenue->name}." : "Desmarcado: {$calcoVenue->name}.");
    }

    public function hide(CalcoVenue $calcoVenue): RedirectResponse
    {
        $hidden = $calcoVenue->hidden_at === null;
        $calcoVenue->forceFill(['hidden_at' => $hidden ? now() : null])->save();

        return back()->with('success', $hidden ? "Ocultado: {$calcoVenue->name}." : "Visible otra vez: {$calcoVenue->name}.");
    }

    public function destroy(Request $request, CalcoVenue $calcoVenue): RedirectResponse
    {
        $calcoVenue->delete();

        activity()
            ->causedBy($request->user())
            ->performedOn($calcoVenue)
            ->withProperties(['type' => 'warning', 'name' => $calcoVenue->name])
            ->log('eliminó un local con calco');

        return back()->with('success', "Eliminado: {$calcoVenue->name}.");
    }

    /**
     * @return LengthAwarePaginator<int, CalcoVenue>
     */
    private function venues(Request $request)
    {
        $city = trim((string) $request->query('ciudad'));
        $type = CalcoVenueType::tryFrom((string) $request->query('tipo'));
        $state = (string) $request->query('estado');

        return CalcoVenue::query()
            ->with('registeredBy')
            ->when($city !== '', fn ($query) => $query->where('city', 'like', '%'.$city.'%'))
            ->when($type !== null, fn ($query) => $query->where('type', $type))
            ->when($state === 'pendientes', fn ($query) => $query->visible()->whereNull('thanked_at'))
            ->when($state === 'duplicados', fn ($query) => $query->whereIn('dedupe_key', CalcoVenue::query()->select('dedupe_key')->groupBy('dedupe_key')->havingRaw('count(*) > 1')))
            ->when($state === 'ocultos', fn ($query) => $query->whereNotNull('hidden_at'), fn ($query) => $query->when($state !== 'duplicados', fn ($visible) => $visible->visible()))
            ->orderBy($state === 'duplicados' ? 'dedupe_key' : 'id', $state === 'duplicados' ? 'asc' : 'desc')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * @return LengthAwarePaginator<int, CalcoDifusor>
     */
    private function difusores(Request $request)
    {
        $city = trim((string) $request->query('ciudad'));

        return CalcoDifusor::query()
            ->with('user')
            ->withCount('venues')
            ->when($city !== '', fn ($query) => $query->where('city', 'like', '%'.$city.'%'))
            ->when($request->boolean('necesita'), fn ($query) => $query->where('needs_calcos', true))
            ->orderBy('province')
            ->orderBy('city')
            ->orderBy('zone')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }
}
