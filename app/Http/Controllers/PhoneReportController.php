<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePhoneReportRequest;
use App\Models\PhoneReport;
use App\Utils\Enums\PhoneReportChannel;
use App\Utils\Enums\PhoneReportReason;
use App\Utils\SEO\SEOManager;
use Carbon\Carbon;

class PhoneReportController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function create()
    {
        $this->seoManager->apply('Denunciá Teléfonos Peligrosos', asset('/storage/site/opengraph/formulario-ingresar-denuncias.png'), 'Denunciá números de teléfono usados para estafas, robos o phishing. Protegé a otros usuarios reportando actividades sospechosas y ayudá a frenar el fraude telefónico.');

        return view('phone-reports.create', [
            'reasons' => PhoneReportReason::cases(),
            'channels' => PhoneReportChannel::cases(),
        ]);
    }

    public function store(StorePhoneReportRequest $request)
    {
        $validated = $request->validated();

        $callDatetime = null;
        if ($validated['call_date'] ?? null) {
            $callDatetime = Carbon::parse($validated['call_date']);
            if ($validated['call_time'] ?? null) {
                $time = Carbon::parse($validated['call_time']);
                $callDatetime->setTime($time->hour, $time->minute);
            }
        }

        $report = PhoneReport::create([
            'user_id' => auth()->id(),
            'phone_raw' => $validated['phone'],
            'phone_normalized' => PhoneReport::normalizePhone($validated['phone']),
            'reason' => $validated['reason'],
            'channel' => $validated['channel'] ?? null,
            'call_datetime' => $callDatetime,
            'description' => $validated['description'],
        ]);

        $redactedPhone = $this->redactPhone($validated['phone']);

        activity()
            ->performedOn($report)
            ->causedBy(auth()->user())
            ->withProperties([
                'type' => 'phone_report',
                'phone_redacted' => $redactedPhone,
                'reason' => $validated['reason'],
            ])
            ->log("reportó número sospechoso {$redactedPhone}");

        return redirect()->route('phone-reports.success');
    }

    public function success()
    {
        return view('phone-reports.success');
    }

    private function redactPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        $lastTwo = substr($digits, -2);

        return str_repeat('*', max(0, strlen($digits) - 2)).$lastTwo;
    }
}
