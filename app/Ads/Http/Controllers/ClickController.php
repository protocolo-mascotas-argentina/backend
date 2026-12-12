<?php

namespace App\Ads\Http\Controllers;

use App\Ads\Models\Ad;
use App\Ads\Models\Click;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ClickController extends Controller
{
    public function track(Request $request, Ad $ad)
    {
        Click::create([
            'ad_id' => $ad->id,
            'user_id' => auth()->id(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $baseUrl = $ad->target_url;

        // Parámetros UTM estándar
        $utmParams = http_build_query([
            'utm_source' => 'misionmascota',
            'utm_medium' => 'banner',
            'utm_campaign' => 'sponsors',
            'utm_content' => 'landing',
        ]);

        $separator = parse_url($baseUrl, PHP_URL_QUERY) ? '&' : '?';

        $redirectUrl = $baseUrl.$separator.$utmParams;

        return redirect()->away($redirectUrl);
    }
}
