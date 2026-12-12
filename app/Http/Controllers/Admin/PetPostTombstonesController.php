<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PetPostKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePruningSettingsRequest;
use App\Models\PetPostTombstone;
use App\Settings\PruningSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Read-only list of pruned posts (tombstones) with their small audit photo,
 * plus the switch and thresholds of the automatic pruning.
 */
class PetPostTombstonesController extends Controller
{
    public function index(Request $request, PruningSettings $settings): View
    {
        $kind = PetPostKind::tryFrom((string) $request->query('tipo', ''));
        $province = trim((string) $request->query('provincia', ''));
        $month = (string) $request->query('mes', '');
        $monthStart = preg_match('/^\d{4}-\d{2}$/', $month) === 1 ? Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth() : null;

        $tombstones = PetPostTombstone::query()
            ->when($kind, fn ($query) => $query->ofKind($kind))
            ->when($province !== '', fn ($query) => $query->where('province', $province))
            ->when($monthStart, fn ($query) => $query->whereBetween('pruned_at', [$monthStart, $monthStart->copy()->endOfMonth()]))
            ->latest('pruned_at')
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.system.tombstones', [
            'tombstones' => $tombstones,
            'kind' => $kind,
            'kinds' => PetPostKind::cases(),
            'province' => $province,
            'provinces' => array_values(config('biz.geo.states', [])),
            'month' => $monthStart?->format('Y-m'),
            'total' => PetPostTombstone::query()->count(),
            'settings' => $settings,
        ]);
    }

    public function photo(PetPostTombstone $tombstone): StreamedResponse
    {
        abort_if($tombstone->photo_path === null, 404);

        $disk = Storage::disk(PetPostTombstone::PHOTO_DISK);
        abort_unless($disk->exists($tombstone->photo_path), 404);

        return $disk->response($tombstone->photo_path, headers: ['Cache-Control' => 'private, max-age=86400']);
    }

    public function updateSettings(UpdatePruningSettingsRequest $request, PruningSettings $settings): RedirectResponse
    {
        $settings->enabled = $request->boolean('enabled');
        $settings->seenAfterDays = $request->integer('seen_after_days');
        $settings->dailyLimit = $request->integer('daily_limit');
        $settings->save();

        activity()->causedBy($request->user())->withProperties($request->validated())->log('actualizó el archivado automático de publicaciones');

        return redirect()->route('admin.system.tombstones.index')->with('success', 'Ajustes del archivado guardados.');
    }
}
