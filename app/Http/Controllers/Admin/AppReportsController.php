<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppTombstoneKind;
use App\Http\Controllers\Controller;
use App\Models\AppModerationReport;
use App\Models\AppModerationTombstone;
use App\Services\MobileApp\AppModeration;
use App\Services\MobileApp\AppModerationKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reports phones send about cases they received (mm-mobile). Staff look at
 * the case as the reporter saw it and may remove the case, a photo or
 * everything its key signed from every phone. Removals are never lifted.
 */
class AppReportsController extends Controller
{
    public function index(Request $request): View
    {
        $open = $request->query('estado') !== 'revisadas';

        $reports = AppModerationReport::query()
            ->when($open, fn ($q) => $q->whereNull('resolved_at'), fn ($q) => $q->whereNotNull('resolved_at'))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $perCase = AppModerationReport::query()->whereIn('case_id', $reports->pluck('case_id'))->selectRaw('case_id, count(*) as n')->groupBy('case_id')->pluck('n', 'case_id');

        return view('admin.app-reports.index', [
            'reports' => $reports,
            'perCase' => $perCase,
            'open' => $open,
            'openCount' => AppModerationReport::query()->whereNull('resolved_at')->count(),
            'tombstones' => AppModerationTombstone::query()->count(),
            'keyUsable' => app(AppModerationKey::class)->usable(),
        ]);
    }

    public function show(AppModerationReport $report): View
    {
        return view('admin.app-reports.show', [
            'report' => $report,
            'sameCase' => AppModerationReport::query()->where('case_id', $report->case_id)->whereKeyNot($report->id)->latest()->get(),
            'sameAuthor' => AppModerationReport::query()->where('author_key', $report->author_key)->where('case_id', '!=', $report->case_id)->count(),
            'tombstones' => AppModerationTombstone::query()->where('author_key', $report->author_key)->latest()->get(),
            'keyUsable' => app(AppModerationKey::class)->usable(),
        ]);
    }

    public function photo(AppModerationReport $report, int $n): StreamedResponse
    {
        $photo = ($report->photos ?? [])[$n] ?? abort(404);

        return Storage::disk(AppModeration::DISK)->response($photo['path'], null, ['Cache-Control' => 'private, no-store']);
    }

    public function remove(Request $request, AppModerationReport $report, AppModeration $moderation): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::enum(AppTombstoneKind::class)],
            'digest' => ['nullable', 'string', 'regex:/^[0-9a-f]{32}$/'],
        ]);
        $kind = AppTombstoneKind::from($data['kind']);
        $target = match ($kind) {
            AppTombstoneKind::CaseId => $report->case_id,
            AppTombstoneKind::Author => $report->author_key,
            AppTombstoneKind::Photo => in_array($data['digest'] ?? '', array_column($report->photos ?? [], 'digest'), true) ? $data['digest'] : abort(422),
        };

        try {
            $moderation->remove($report, $kind, $target, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        activity()->causedBy($request->user())->performedOn($report)->withProperties(['kind' => $kind->value, 'target' => $target])->log('Quitó contenido de la app móvil');

        return redirect()->route('admin.app-reports.index')->with('success', $kind->label().': quitado de todos los teléfonos a medida que se conecten.');
    }

    public function dismiss(Request $request, AppModerationReport $report, AppModeration $moderation): RedirectResponse
    {
        $moderation->dismiss($report, $request->user());

        return redirect()->route('admin.app-reports.index')->with('success', 'Denuncia descartada.');
    }
}
