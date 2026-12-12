<?php

namespace App\Http\Controllers;

use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportDirectoryController extends Controller
{
    public function __construct(
        private SEOManager $seoManager
    ) {}

    public function index(Request $request)
    {
        // Apply SEO
        $this->seoManager->apply(
            'Partes Semanales - Reportes de Mascotas Perdidas y Encontradas',
            asset('/storage/site/opengraph/partes-semanales.png'),
            'Accede a los reportes semanales de mascotas perdidas, encontradas, avistadas y reencontradas en Argentina. Información actualizada de búsquedas activas de perros y gatos.'
        );

        // Track access
        activity()
            ->withProperties([
                'action' => 'viewed_reports_index',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'referer' => $request->header('referer'),
            ])
            ->log('consultó el índice de Partes Semanales');

        $files = collect(Storage::disk('public')->files('reports'))
            ->filter(fn ($file) => preg_match('/^reports\/parte_S\d{2}\.html$/', $file))
            ->sortDesc()
            ->map(fn ($file) => [
                'name' => basename($file),
                'filename' => basename($file, '.html'),
                'url' => route('public.reports.show', ['filename' => basename($file, '.html')]),
                'week' => (int) preg_replace('/[^0-9]/', '', $file),
            ]);

        return view('reports.index', ['reports' => $files]);
    }

    public function show(Request $request, string $filename)
    {
        // Security: only allow parte_S## format
        if (! preg_match('/^parte_S\d{2}$/', $filename)) {
            abort(404);
        }

        $filepath = "reports/{$filename}.html";

        if (! Storage::disk('public')->exists($filepath)) {
            abort(404);
        }

        // Read HTML to extract metadata
        $html = Storage::disk('public')->get($filepath);

        // Extract week number and date range from HTML
        $weekNumber = (int) preg_replace('/[^0-9]/', '', $filename);
        preg_match('/Parte semanal \((.+?) al (.+?)\)/', $html, $dateMatches);
        $dateRange = isset($dateMatches[1]) && isset($dateMatches[2])
            ? "{$dateMatches[1]} al {$dateMatches[2]}"
            : "Semana {$weekNumber}";

        // Extract counts for SEO description
        preg_match('/Perdidos: <strong>(\d+)<\/strong>/', $html, $lostMatch);
        preg_match('/Encontrados: <strong>(\d+)<\/strong>/', $html, $foundMatch);
        preg_match('/Avistados.*?: <strong>(\d+)<\/strong>/', $html, $seenMatch);

        $lostCount = $lostMatch[1] ?? 0;
        $foundCount = $foundMatch[1] ?? 0;
        $seenCount = $seenMatch[1] ?? 0;

        $description = "Parte semanal {$dateRange}: {$lostCount} mascotas perdidas, {$foundCount} encontradas, {$seenCount} avistadas. Información detallada de búsquedas activas de perros y gatos en Argentina.";

        // Apply SEO using SEOManager
        $this->seoManager->apply(
            "Parte Semanal {$dateRange} - Mascotas Perdidas y Encontradas",
            asset('/storage/site/opengraph/parte-semanal.png'),
            $description
        );

        // Track access
        activity()
            ->withProperties([
                'action' => 'viewed_individual_report',
                'report_filename' => $filename,
                'week_number' => $weekNumber,
                'date_range' => $dateRange,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'referer' => $request->header('referer'),
                'session_id' => $request->session()->getId(),
            ])
            ->log("visualizó el parte semanal: {$filename} ({$dateRange})");

        // Get all available reports for navigation
        $allReports = collect(Storage::disk('public')->files('reports'))
            ->filter(fn ($file) => preg_match('/^reports\/parte_S\d{2}\.html$/', $file))
            ->sortDesc()
            ->map(fn ($file) => [
                'name' => basename($file, '.html'),
                'week' => (int) preg_replace('/[^0-9]/', '', $file),
                'url' => route('public.reports.show', ['filename' => basename($file, '.html')]),
                'is_current' => basename($file, '.html') === $filename,
            ])
            ->values();

        // Inject SEO meta tags using SEOManager
        $html = $this->injectSeoMetaTags($html);

        // Inject navigation
        $html = $this->injectNavigation($html, $allReports, $filename);

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function injectNavigation(string $html, $reports, string $currentFilename): string
    {
        $navHtml = view('reports.partials.navigation', [
            'reports' => $reports,
            'currentFilename' => $currentFilename,
        ])->render();

        // Inject after opening <body> tag
        return preg_replace('/(<body[^>]*>)/i', '$1'.$navHtml, $html, 1);
    }

    private function injectSeoMetaTags(string $html): string
    {
        // Generate custom SEO meta tags for static HTML injection
        // Note: We can't use SEOManager here because seo() method is protected

        // Extract existing title from HTML
        preg_match('/<title>(.*?)<\/title>/i', $html, $titleMatch);
        $existingTitle = $titleMatch[1] ?? 'Parte Semanal';

        // Extract date range and counts if available
        preg_match('/Parte semanal \((.+?) al (.+?)\)/', $html, $dateMatches);
        preg_match('/Perdidos: <strong>(\d+)<\/strong>/', $html, $lostMatch);
        preg_match('/Encontrados: <strong>(\d+)<\/strong>/', $html, $foundMatch);

        $dateRange = isset($dateMatches[1]) && isset($dateMatches[2])
            ? "{$dateMatches[1]} al {$dateMatches[2]}"
            : '';
        $lostCount = $lostMatch[1] ?? 0;
        $foundCount = $foundMatch[1] ?? 0;

        $currentUrl = url()->current();
        $description = $dateRange
            ? "Parte semanal {$dateRange}: {$lostCount} mascotas perdidas, {$foundCount} encontradas. Información detallada de búsquedas activas en Argentina."
            : 'Parte semanal de mascotas perdidas, encontradas y avistadas en Argentina.';

        $siteName = config('seo.sitename', 'Misión Mascota');
        $imageUrl = asset('/storage/site/opengraph/parte-semanal.png');

        $seoTags = <<<HTML

    <!-- SEO Meta Tags (Generated) -->
    <meta name="description" content="{$description}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{$currentUrl}">

    <!-- Open Graph -->
    <meta property="og:type" content="article">
    <meta property="og:title" content="{$existingTitle}">
    <meta property="og:description" content="{$description}">
    <meta property="og:url" content="{$currentUrl}">
    <meta property="og:site_name" content="{$siteName}">
    <meta property="og:image" content="{$imageUrl}">
    <meta property="og:locale" content="es_AR">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{$existingTitle}">
    <meta name="twitter:description" content="{$description}">
    <meta name="twitter:image" content="{$imageUrl}">
HTML;

        // Inject before closing </head> tag
        return preg_replace('/(<\/head>)/i', $seoTags."\n    ".'$1', $html, 1);
    }
}
