<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class YearlyReportController extends Controller
{
    /**
     * Show the yearly report form
     */
    public function index(Request $request): \Illuminate\View\View
    {
        $currentYear = now()->year;
        $years = range($currentYear, $currentYear - 5);

        // Get selected year from request, default to current year
        $selectedYear = $request->get('year', $currentYear);

        // Load existing insights for selected year
        $insightsPath = storage_path("app/reports/insights-{$selectedYear}.json");
        $insights = [];

        if (file_exists($insightsPath)) {
            $json = file_get_contents($insightsPath);
            $insights = json_decode($json, true) ?? [];
        }

        // Get list of generated reports
        $reports = $this->getGeneratedReports();

        return view('admin.yearly-report.index', compact('years', 'insights', 'reports', 'selectedYear'));
    }

    /**
     * Save insights
     */
    public function saveInsights(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'year' => 'required|integer|min:2020|max:'.(now()->year),
            'proyecto' => 'nullable|string|max:1000',
            'comunidad' => 'nullable|string|max:1000',
            'publicaciones' => 'nullable|string|max:1000',
            'geografia' => 'nullable|string|max:1000',
            'mascotas' => 'nullable|string|max:1000',
            'sostenibilidad' => 'nullable|string|max:1000',
            'cafecitos_recibidos' => 'nullable|integer|min:0',
            'locales_con_calcos' => 'nullable|integer|min:0',
            'year_highlights' => 'nullable|array',
            'year_highlights.*' => 'nullable|string|max:500',
            'agradecimientos_comment' => 'nullable|string|max:1000',
            'sponsors' => 'nullable|array',
            'sponsors.*.name' => 'required_with:sponsors|string|max:255',
            'sponsors.*.logo' => 'nullable|image|max:2048',
            'sponsors.*.existing_logo' => 'nullable|string',
        ]);

        $year = $validated['year'];

        // Load existing insights for this year to preserve sponsor logos
        $insightsPath = storage_path("app/reports/insights-{$year}.json");
        $existingInsights = [];

        if (file_exists($insightsPath)) {
            $json = file_get_contents($insightsPath);
            $existingInsights = json_decode($json, true) ?? [];
        }

        // Keep empty strings and zeros, but filter out null values (exclude year and sponsors)
        $insights = array_filter($validated, fn ($value, $key) => $value !== null && $value !== '' && ! in_array($key, ['year', 'sponsors']),
            ARRAY_FILTER_USE_BOTH
        );

        // Filter out empty year highlights
        if (isset($insights['year_highlights'])) {
            $insights['year_highlights'] = array_values(array_filter($insights['year_highlights'], fn ($item) => ! empty($item)));
        }

        // Handle sponsors and their logos
        if (isset($validated['sponsors']) && is_array($validated['sponsors'])) {
            $sponsorsData = [];
            $sponsorsPath = storage_path('app/reports/sponsors');

            // Ensure sponsors directory exists
            if (! is_dir($sponsorsPath)) {
                mkdir($sponsorsPath, 0755, true);
            }

            foreach ($validated['sponsors'] as $index => $sponsor) {
                if (empty($sponsor['name'])) {
                    continue;
                }

                $logoPath = null;

                // Handle new logo upload
                if ($request->hasFile("sponsors.{$index}.logo")) {
                    $file = $request->file("sponsors.{$index}.logo");
                    $filename = time().'_'.$index.'_'.$file->getClientOriginalName();
                    $file->move($sponsorsPath, $filename);
                    $logoPath = $filename;

                    // Delete old logo if exists
                    if (! empty($sponsor['existing_logo']) && file_exists($sponsorsPath.'/'.$sponsor['existing_logo'])) {
                        unlink($sponsorsPath.'/'.$sponsor['existing_logo']);
                    }
                } elseif (! empty($sponsor['existing_logo'])) {
                    // Keep existing logo
                    $logoPath = $sponsor['existing_logo'];
                }

                $sponsorsData[] = [
                    'name' => $sponsor['name'],
                    'logo' => $logoPath,
                ];
            }

            $insights['sponsors'] = $sponsorsData;
        }

        $insightsPath = storage_path("app/reports/insights-{$year}.json");

        // Ensure directory exists
        if (! is_dir(dirname($insightsPath))) {
            mkdir(dirname($insightsPath), 0755, true);
        }

        file_put_contents($insightsPath, json_encode($insights, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return redirect()->route('admin.yearly-report.index', ['year' => $year])
            ->with('success', "Insights para el año {$year} guardados correctamente");
    }

    /**
     * Load legacy insights from insights.json
     */
    public function loadLegacy(Request $request): \Illuminate\Http\RedirectResponse
    {
        $year = $request->get('year', now()->year);

        $legacyPath = storage_path('app/reports/insights.json');

        if (! file_exists($legacyPath)) {
            return redirect()->route('admin.yearly-report.index', ['year' => $year])
                ->with('error', 'No se encontró el archivo de configuración antigua (insights.json)');
        }

        // Read legacy insights
        $json = file_get_contents($legacyPath);
        $legacyInsights = json_decode($json, true) ?? [];

        if (empty($legacyInsights)) {
            return redirect()->route('admin.yearly-report.index', ['year' => $year])
                ->with('error', 'El archivo de configuración antigua está vacío');
        }

        // Save to year-specific file
        $yearInsightsPath = storage_path("app/reports/insights-{$year}.json");

        file_put_contents($yearInsightsPath, json_encode($legacyInsights, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return redirect()->route('admin.yearly-report.index', ['year' => $year])
            ->with('success', "Configuración antigua cargada correctamente para el año {$year}");
    }

    /**
     * Generate report
     */
    public function generate(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'year' => 'required|integer|min:2020|max:'.(now()->year),
            'format' => 'required|in:html,pdf',
            'use_insights' => 'nullable|boolean',
        ]);

        $year = $validated['year'];
        $format = $validated['format'];
        $useInsights = $validated['use_insights'] ?? false;

        $command = "app:generate-yearly-balance-report {$year} --format={$format}";

        if ($useInsights) {
            $insightsPath = storage_path("app/reports/insights-{$year}.json");
            if (file_exists($insightsPath)) {
                $command .= " --insights={$insightsPath}";
            }
        }

        Artisan::call($command);

        $extension = $format === 'pdf' ? 'pdf' : 'html';
        $filename = "yearly-balance-{$year}.{$extension}";

        return back()->with('success', "Reporte generado: {$filename}");
    }

    /**
     * Show public yearly report
     */
    public function show(int $year): \Illuminate\View\View|\Illuminate\Http\RedirectResponse
    {
        // Validate year
        if ($year < 2020 || $year > now()->year) {
            abort(404, 'Reporte no disponible para este año');
        }

        // Check if HTML report exists
        $htmlPath = storage_path("app/reports/yearly-balance-{$year}.html");

        if (! file_exists($htmlPath)) {
            abort(404, 'Reporte no disponible. Debe ser generado primero desde el panel de administración.');
        }

        // Read and return the HTML
        $htmlContent = file_get_contents($htmlPath);

        // Wrap in a proper view with SEO meta tags
        return view('reports.yearly-balance-public', [
            'year' => $year,
            'htmlContent' => $htmlContent,
            'pdfExists' => file_exists(storage_path("app/reports/yearly-balance-{$year}.pdf")),
        ]);
    }

    /**
     * Download generated report
     */
    public function download(string $filename): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $filePath = storage_path("app/reports/{$filename}");

        if (! file_exists($filePath)) {
            abort(404, 'Archivo no encontrado');
        }

        return response()->download($filePath);
    }

    /**
     * Delete generated report
     */
    public function delete(string $filename): \Illuminate\Http\RedirectResponse
    {
        $filePath = storage_path("app/reports/{$filename}");

        if (file_exists($filePath) && str_starts_with($filename, 'yearly-balance-')) {
            unlink($filePath);

            return back()->with('success', 'Reporte eliminado correctamente');
        }

        return back()->with('error', 'Archivo no encontrado');
    }

    /**
     * Get list of generated reports
     */
    protected function getGeneratedReports(): array
    {
        $reportsPath = storage_path('app/reports/');

        if (! is_dir($reportsPath)) {
            return [];
        }

        $files = glob($reportsPath.'yearly-balance-*.{html,pdf}', GLOB_BRACE);

        return collect($files)->map(function ($file) {
            $filename = basename($file);
            $type = pathinfo($file, PATHINFO_EXTENSION);

            // Extract year from filename (yearly-balance-2024.html)
            preg_match('/yearly-balance-(\d{4})/', $filename, $matches);
            $year = $matches[1] ?? null;

            return [
                'filename' => $filename,
                'size' => filesize($file),
                'modified' => filemtime($file),
                'type' => $type,
                'year' => $year,
            ];
        })->sortByDesc('modified')->values()->toArray();
    }
}
