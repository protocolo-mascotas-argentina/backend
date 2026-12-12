<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Calcos\StoreCalcoMasterVersion;
use App\Enums\CalcoAdhesive;
use App\Enums\CalcoCut;
use App\Enums\CalcoLamination;
use App\Enums\CalcoMaterial;
use App\Enums\CalcoOrientation;
use App\Enums\CalcoShape;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCalcoModelRequest;
use App\Http\Requests\Admin\UploadCalcoMasterRequest;
use App\Models\CalcoModel;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * The calco catalog: each model's ficha técnica, its master versions and
 * whether it is on the public page. Publishing goes through the model's own
 * printability check, and a model whose new measures its master no longer
 * meets is taken off the page.
 */
class CalcoModelsAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.calcos.models.index', [
            'models' => CalcoModel::query()->with('currentVersion')->withCount('versions')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.calcos.models.form', [
            'model' => new CalcoModel([
                'shape' => CalcoShape::Circle,
                'bleed_mm' => 3,
                'safe_zone_mm' => 3,
                'material' => CalcoMaterial::WhiteVinyl,
                'adhesive' => CalcoAdhesive::Permanent,
                'lamination' => CalcoLamination::Matte,
                'cut' => CalcoCut::KissCut,
                'orientation' => CalcoOrientation::Normal,
                'color_profile' => 'sRGB',
                'min_dpi' => 300,
                'sort_order' => 0,
            ]),
            ...$this->options(),
        ]);
    }

    public function store(SaveCalcoModelRequest $request): RedirectResponse
    {
        $model = CalcoModel::query()->create($request->attributesForModel());

        return redirect()->route('admin.calcos.models.edit', $model)->with('success', 'Modelo creado. Subí el archivo maestro para poder publicarlo.');
    }

    public function edit(CalcoModel $calcoModel): View
    {
        return view('admin.calcos.models.form', [
            'model' => $calcoModel->load(['currentVersion', 'versions' => fn ($query) => $query->latest('number')->with('uploader')]),
            ...$this->options(),
        ]);
    }

    public function update(SaveCalcoModelRequest $request, CalcoModel $calcoModel): RedirectResponse
    {
        $calcoModel->update($request->attributesForModel());

        if ($calcoModel->isPublished() && ($issue = $calcoModel->printabilityIssue()) !== null) {
            $calcoModel->unpublish();

            return back()->with('error', "Guardado, pero lo sacamos de la página pública: {$issue}");
        }

        return back()->with('success', 'Ficha técnica guardada.');
    }

    public function upload(UploadCalcoMasterRequest $request, CalcoModel $calcoModel, StoreCalcoMasterVersion $storeVersion): RedirectResponse
    {
        try {
            $version = $storeVersion->handle($calcoModel, (string) $request->file('master')->getRealPath(), $request->user());
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if (! $version->wasRecentlyCreated) {
            return back()->with('status', "Ese archivo ya es la versión vigente ({$version->label()}).");
        }

        activity()
            ->causedBy($request->user())
            ->performedOn($calcoModel)
            ->withProperties(['type' => 'info', 'version' => $version->number, 'sha256' => $version->sha256])
            ->log('subió un archivo maestro de calco');

        $issue = $calcoModel->unsetRelation('currentVersion')->printabilityIssue();

        return back()->with($issue === null ? 'success' : 'error', $issue === null
            ? "Maestro {$version->label()} guardado. Los paquetes nuevos usan esta versión."
            : "Maestro {$version->label()} guardado, pero no se puede publicar: {$issue}");
    }

    public function publish(Request $request, CalcoModel $calcoModel): RedirectResponse
    {
        try {
            $calcoModel->publish();
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        activity()->causedBy($request->user())->performedOn($calcoModel)->withProperties(['type' => 'info'])->log('publicó un modelo de calco');

        return back()->with('success', "{$calcoModel->name} está en la página pública.");
    }

    public function unpublish(Request $request, CalcoModel $calcoModel): RedirectResponse
    {
        $calcoModel->unpublish();

        activity()->causedBy($request->user())->performedOn($calcoModel)->withProperties(['type' => 'info'])->log('despublicó un modelo de calco');

        return back()->with('success', "{$calcoModel->name} ya no está en la página pública. Los paquetes emitidos siguen siendo válidos.");
    }

    /**
     * @return array<string, array<int, \UnitEnum>>
     */
    private function options(): array
    {
        return [
            'shapes' => CalcoShape::cases(),
            'materials' => CalcoMaterial::cases(),
            'adhesives' => CalcoAdhesive::cases(),
            'laminations' => CalcoLamination::cases(),
            'cuts' => CalcoCut::cases(),
            'orientations' => CalcoOrientation::cases(),
        ];
    }
}
