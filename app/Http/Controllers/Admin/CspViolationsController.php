<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CspViolation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CspViolationsController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('system');

        $directive = (string) $request->query('directive', '');

        return view('admin.system.csp-violations', [
            'violations' => CspViolation::query()
                ->when($directive !== '', fn ($query) => $query->where('directive', $directive))
                ->orderByDesc('hits')
                ->orderByDesc('last_seen_at')
                ->paginate(50)
                ->withQueryString(),
            'directives' => CspViolation::query()
                ->selectRaw('directive, SUM(hits) as total')
                ->groupBy('directive')
                ->orderByDesc('total')
                ->pluck('total', 'directive'),
            'directive' => $directive,
            'retentionDays' => CspViolation::RETENTION_DAYS,
        ]);
    }
}
