<?php

namespace App\Http\Requests\MobileApp;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A phone's daily usage reports (mm-mobile docs/stats.md). Only the envelope
 * and each day's shape are checked here; the case lists (up to 3000 entries
 * each) are read entry by entry in AppStats, which skips malformed ones.
 */
class StoreAppStatsRequest extends FormRequest
{
    public const int MAX_REPORTS = 30;

    public const int MAX_CASES = 3000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $count = ['required', 'integer', 'min:0', 'max:1000000'];
        $flag = ['required', 'integer', 'in:0,1'];

        return [
            'id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/'],
            'salt' => ['required', 'string', 'max:8'],
            'reports' => ['required', 'array', 'min:1', 'max:'.self::MAX_REPORTS],
            'reports.*.d' => ['required', 'date_format:Y-m-d'],
            'reports.*.v' => ['required', 'string', 'max:20'],
            'reports.*.g' => ['sometimes', 'array'],
            'reports.*.g.p' => ['nullable', 'string', 'max:60'],
            'reports.*.g.c' => ['nullable', 'string', 'regex:/^[0-9b-hjkmnp-z]{4}$/'],
            'reports.*.g.s' => ['required_with:reports.*.g', 'string', 'in:zone,own,derived'],
            'reports.*.u.pwa' => $flag,
            'reports.*.u.os' => ['required', 'string', 'in:android,ios,desktop,other'],
            'reports.*.u.notif' => ['required', 'string', 'max:10'],
            'reports.*.n.sync.qr' => $count,
            'reports.*.n.sync.rtc' => $count,
            'reports.*.n.sync.file' => $count,
            'reports.*.n.sync.link' => $count,
            'reports.*.n.peers' => $count,
            'reports.*.n.contacts' => $count,
            'reports.*.n.att' => $flag,
            'reports.*.n.met' => $flag,
            'reports.*.n.pub' => $flag,
            'reports.*.c.held' => ['present', 'array'],
            'reports.*.c.created' => ['present', 'array'],
            'reports.*.c.received' => $count,
            'reports.*.c.sent' => $count,
            'reports.*.c.reunited' => $count,
            'reports.*.c.closed' => $count,
            'reports.*.c.imported' => $count,
            'reports.*.e.votes' => $count,
            'reports.*.e.knocksOut' => $count,
            'reports.*.e.knocksIn' => $count,
            'reports.*.e.followed' => $count,
            'reports.*.e.volunteer' => $flag,
            'reports.*.e.family' => $count,
            'reports.*.e.keeper' => $count,
            'reports.*.e.matches' => $count,
            'reports.*.a' => ['present', 'array', 'max:'.self::MAX_CASES],
            'reports.*.w' => ['sometimes', 'array', 'max:'.self::MAX_CASES],
        ];
    }
}
