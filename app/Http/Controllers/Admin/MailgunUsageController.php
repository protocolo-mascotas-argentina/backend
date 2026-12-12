<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Mailgun\MailgunUsageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MailgunUsageController extends Controller
{
    private const RANGES = ['month' => 'Mes actual', '7' => '7 días', '30' => '30 días', '90' => '90 días'];

    public function __construct(private MailgunUsageService $usage) {}

    public function index(Request $request): View
    {
        $this->authorize('system');

        $range = (string) $request->query('range', 'month');
        $range = array_key_exists($range, self::RANGES) ? $range : 'month';

        $end = Carbon::now();
        $start = $range === 'month'
            ? Carbon::now()->startOfMonth()
            : Carbon::now()->subDays((int) $range)->startOfDay();

        return view('admin.mailgun-usage.index', [
            'ranges' => self::RANGES,
            'range' => $range,
            'start' => $start,
            'end' => $end,
            'configured' => $this->usage->isConfigured(),
            'domain' => config('services.mailgun.domain'),
            'monthlyLimit' => $this->usage->monthlyLimit(),
            'sentInRange' => $this->usage->sentBetween($start, $end),
        ]);
    }
}
