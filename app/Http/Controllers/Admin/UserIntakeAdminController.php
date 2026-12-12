<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserIdentity;
use App\Enums\UserIntent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendIntakeFollowupsRequest;
use App\Http\Requests\Admin\UpdateIntakeSettingsRequest;
use App\Http\Requests\Admin\UserIntakeReportRequest;
use App\Mail\IntakeFollowupEmail;
use App\Models\UserIntake;
use App\Services\Intake\IntakeReport;
use App\Services\Mail\OutboundMail;
use App\Settings\IntakeSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What accounts without posts told us on "contanos sobre vos": the breakdown,
 * the business leads, the wall's settings and the follow-up email, which only
 * ever goes out from here, by hand.
 */
class UserIntakeAdminController extends Controller
{
    private const int PER_PAGE = 50;

    public function __construct(private IntakeReport $report) {}

    public function index(UserIntakeReportRequest $request, IntakeSettings $settings): View
    {
        $since = $request->since();

        return view('admin.intake.index', [
            'settings' => $settings,
            'period' => $request->period(),
            'identityFilter' => $request->identity(),
            'intents' => UserIntent::cases(),
            'identities' => UserIdentity::cases(),
            'businessIdentities' => UserIdentity::businesses(),
            'intentCounts' => $this->report->intentCounts($since),
            'identityCounts' => $this->report->identityCounts($since),
            'rates' => $this->report->rates($since),
            'leads' => $this->report->leads($request->identity())->paginate(self::PER_PAGE, ['*'], 'leads')->withQueryString(),
            'statements' => $this->report->signupStatements()->paginate(self::PER_PAGE, ['*'], 'statements')->withQueryString(),
            'candidates' => $this->report->followupCandidates()->paginate(self::PER_PAGE, ['*'], 'candidates')->withQueryString(),
        ]);
    }

    public function export(UserIntakeReportRequest $request): StreamedResponse
    {
        $leads = $this->report->leads($request->identity())->get();

        return response()->streamDownload(function () use ($leads): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Rubro', 'Nombre', 'Localidad', 'Contacto', 'Cuenta', 'Email', 'Motivos', 'Respondió el']);

            foreach ($leads as $lead) {
                fputcsv($output, [
                    $lead->identity->label(),
                    $lead->business_name,
                    $lead->business_locality,
                    $lead->business_contact,
                    $lead->user->name,
                    $lead->user->email,
                    $lead->intentCases()->map->label()->implode(' · '),
                    $lead->answered_at->format('Y-m-d H:i'),
                ]);
            }

            fclose($output);
        }, 'contactos-intake-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function updateSettings(UpdateIntakeSettingsRequest $request, IntakeSettings $settings): RedirectResponse
    {
        $previous = $this->snapshot($settings);

        $settings->enabled = $request->boolean('enabled');
        $settings->graceDays = (int) $request->validated('grace_days');
        $settings->sightingGraceDays = (int) $request->validated('sighting_grace_days');
        $settings->snoozeDays = (int) $request->validated('snooze_days');
        $settings->maxSnoozes = (int) $request->validated('max_snoozes');
        $settings->save();

        activity()
            ->causedBy($request->user())
            ->withProperties(['from' => $previous, 'to' => $this->snapshot($settings)])
            ->log('Ajustó el formulario "contanos sobre vos"');

        return redirect()->route('admin.intake.index')->with('success', 'Ajustes guardados.');
    }

    /**
     * Only people still in the candidate list are emailed, so a stale page or
     * a double click never sends twice.
     */
    public function sendFollowups(SendIntakeFollowupsRequest $request): RedirectResponse
    {
        $intakes = $this->report->followupCandidates()
            ->whereKey($request->validated('intake_ids'))
            ->get();

        $intakes->each(function (UserIntake $intake) use ($request): void {
            OutboundMail::send(new IntakeFollowupEmail($intake));
            $intake->update(['followup_sent_at' => now()]);

            activity()
                ->causedBy($request->user())
                ->performedOn($intake->user)
                ->withProperties(['type' => 'info'])
                ->log('Envió el email de seguimiento de "contanos sobre vos"');
        });

        $skipped = count($request->validated('intake_ids')) - $intakes->count();

        return redirect()->back()->with('success', trim(
            "Seguimiento encolado para {$intakes->count()} ".($intakes->count() === 1 ? 'persona.' : 'personas.')
            .($skipped > 0 ? " {$skipped} ya no estaban pendientes y se omitieron." : '')
        ));
    }

    /**
     * @return array<string, int|bool>
     */
    private function snapshot(IntakeSettings $settings): array
    {
        return [
            'enabled' => $settings->enabled,
            'grace_days' => $settings->graceDays,
            'sighting_grace_days' => $settings->sightingGraceDays,
            'snooze_days' => $settings->snoozeDays,
            'max_snoozes' => $settings->maxSnoozes,
        ];
    }
}
