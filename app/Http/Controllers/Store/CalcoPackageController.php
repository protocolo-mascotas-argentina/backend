<?php

namespace App\Http\Controllers\Store;

use App\Actions\Calcos\GenerateCalcoPackage;
use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateCalcoPackageRequest;
use App\Models\CalcoPackage;
use App\Services\Calcos\CalcoAccess;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generating a calco package and downloading it. Only the person it was made
 * for can download it, while its window is open, and every download is
 * logged.
 */
class CalcoPackageController extends Controller
{
    public function store(GenerateCalcoPackageRequest $request, GenerateCalcoPackage $generate): RedirectResponse
    {
        try {
            $package = $generate->handle($request->user(), $request->modelIds(), $request->ip());
        } catch (DomainException $exception) {
            return redirect()->to(route('store.calcos.print').'#paquetes')->with('calcos', $exception->getMessage());
        }

        return redirect()->to(route('store.calcos.print').'#paquetes')
            ->with('calcos', "Listo: tu paquete {$package->code()} está disponible para descargar hasta el {$package->expires_at->format('d/m/Y')}.");
    }

    public function download(Request $request, CalcoPackage $calcoPackage, CalcoAccess $access): StreamedResponse|RedirectResponse
    {
        $user = $request->user();

        abort_unless($calcoPackage->user_id === $user->id, 403);
        abort_if($access->isBlocked($user), 403);

        if (! $calcoPackage->isDownloadable()) {
            return redirect()->to(route('store.calcos.print').'#paquetes')
                ->with('calcos', "El paquete {$calcoPackage->code()} ya no se puede descargar.");
        }

        $calcoPackage->hits()->create([
            'user_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 509),
        ]);

        return Storage::disk(CalcoPackage::DISK)->download($calcoPackage->path, $calcoPackage->filename(), [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
