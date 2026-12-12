<?php

namespace App\Console\Commands;

use App\Ads\Models\Ad;
use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\Reporting\PostCounts;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class GenerateYearlyBalanceReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-yearly-balance-report
                            {year? : The year for the report (default: current year)}
                            {--format=console : Output format: console, html, pdf}
                            {--output= : Output file path (optional, default: storage/app/reports/)}
                            {--insights= : Path to JSON file with custom insights for each section}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a comprehensive yearly balance report with statistics and insights';

    protected int $year;

    protected array $data = [];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->year = (int) ($this->argument('year') ?? now()->year);
        $format = $this->option('format');

        $this->info("🎉 Generating Yearly Balance Report for {$this->year}...");
        $this->newLine();

        // Load custom insights if provided
        $this->loadInsights();

        // Collect all data
        $this->collectProjectData();
        $this->collectCommunityData();
        $this->collectPublicationsData();
        $this->collectGeographyData();
        $this->collectPetsData();
        $this->collectSustainabilityData();
        $this->collectMonthlyData();

        // Handle output format
        match ($format) {
            'html' => $this->exportHtml(),
            'pdf' => $this->exportPdf(),
            default => $this->displayReport(),
        };

        $this->newLine();
        $this->info('✓ Report generated successfully!');

        return self::SUCCESS;
    }

    /**
     * Collect project data
     */
    protected function collectProjectData(): void
    {
        $startDate = "{$this->year}-01-01 00:00:00";
        $endDate = "{$this->year}-12-31 23:59:59";

        // Days since project started (assuming first user or first post)
        $projectStartDate = User::whereNotNull('created_at')->orderBy('created_at')->first()?->created_at ?? now();

        $daysRunning = $projectStartDate->diffInDays(now());

        // Count testimonials received this year
        $testimonialsThisYear = Testimonial::whereBetween('created_at', [$startDate, $endDate])->count();

        $this->data['proyecto'] = [
            'dias_funcionando' => $daysRunning,
            'fecha_inicio' => $projectStartDate->format('Y-m-d'),
            'testimonios' => $testimonialsThisYear,
        ];
    }

    /**
     * Collect community data
     */
    protected function collectCommunityData(): void
    {
        $startDate = "{$this->year}-01-01 00:00:00";
        $endDate = "{$this->year}-12-31 23:59:59";

        // Total users
        $totalUsers = User::count();
        $newUsers = User::whereBetween('created_at', [$startDate, $endDate])->count();

        // Active users (users who created posts)
        $activeUsers = User::whereHas('lostPets', function ($query) use ($startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        })->orWhereHas('foundPets', function ($query) use ($startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        })->count();

        // Users with complete profiles (have Profile record and completion > 60%)
        $usersWithProfiles = User::whereHas('profile')
            ->with('profile')
            ->get()
            ->filter(function ($user) {
                return $user->profile && $user->profile->completion_percentage > 60;
            })
            ->count();

        $this->data['comunidad'] = [
            'total_usuarios' => $totalUsers,
            'nuevos_usuarios' => $newUsers,
            'usuarios_activos' => $activeUsers,
            'perfiles_completos' => $usersWithProfiles,
        ];
    }

    /**
     * Collect publications data
     */
    protected function collectPublicationsData(): void
    {
        $startDate = "{$this->year}-01-01 00:00:00";
        $endDate = "{$this->year}-12-31 23:59:59";

        $lostCount = LostPet::whereBetween('created_at', [$startDate, $endDate])->count();
        $foundCount = FoundPet::whereBetween('created_at', [$startDate, $endDate])->count();
        $seenCount = app(PostCounts::class)->createdBetween(PetPostKind::Seen, Carbon::parse($startDate), Carbon::parse($endDate));

        // Reunifications
        $reunitedCount = LostPet::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', PostStatus::REUNITED->value)
            ->count();

        $this->data['publicaciones'] = [
            'perdidas' => $lostCount,
            'encontradas' => $foundCount,
            'reencuentros' => $reunitedCount,
            'avistajes_rapidos' => $seenCount,
            'total' => $lostCount + $foundCount + $seenCount,
        ];
    }

    /**
     * Collect geography data
     */
    protected function collectGeographyData(): void
    {
        $startDate = "{$this->year}-01-01 00:00:00";
        $endDate = "{$this->year}-12-31 23:59:59";

        // Top cities (keeping for compatibility)
        $topCities = LostPet::whereBetween('lost_pets.created_at', [$startDate, $endDate])
            ->join('locations', 'lost_pets.location_id', '=', 'locations.id')
            ->selectRaw('locations.city, COUNT(*) as count')
            ->groupBy('locations.city')
            ->orderByDesc('count')
            ->limit(5)
            ->get()
            ->toArray();

        // Top provinces
        $topProvinces = LostPet::whereBetween('lost_pets.created_at', [$startDate, $endDate])
            ->join('locations', 'lost_pets.location_id', '=', 'locations.id')
            ->selectRaw('locations.state as province, COUNT(*) as count')
            ->whereNotNull('locations.state')
            ->groupBy('locations.state')
            ->orderByDesc('count')
            ->limit(10)
            ->get()
            ->toArray();

        $this->data['geografia'] = [
            'top_cities' => $topCities,
            'top_provincias' => $topProvinces,
        ];
    }

    /**
     * Collect pets data
     */
    protected function collectPetsData(): void
    {
        $startDate = "{$this->year}-01-01 00:00:00";
        $endDate = "{$this->year}-12-31 23:59:59";

        $lostBySpecies = LostPet::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('species, COUNT(*) as count')
            ->groupBy('species')
            ->pluck('count', 'species')
            ->toArray();

        $foundBySpecies = FoundPet::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('species, COUNT(*) as count')
            ->groupBy('species')
            ->pluck('count', 'species')
            ->toArray();

        // Total dogs and cats (combining lost and found)
        $totalDogs = ($lostBySpecies[Species::DOG->value] ?? 0) + ($foundBySpecies[Species::DOG->value] ?? 0);
        $totalCats = ($lostBySpecies[Species::CAT->value] ?? 0) + ($foundBySpecies[Species::CAT->value] ?? 0);

        // Gender distribution
        $maleCount = LostPet::whereBetween('created_at', [$startDate, $endDate])
            ->where('gender', Gender::MALE->value)
            ->count();
        $maleCount += FoundPet::whereBetween('created_at', [$startDate, $endDate])
            ->where('gender', Gender::MALE->value)
            ->count();

        $femaleCount = LostPet::whereBetween('created_at', [$startDate, $endDate])
            ->where('gender', Gender::FEMALE->value)
            ->count();
        $femaleCount += FoundPet::whereBetween('created_at', [$startDate, $endDate])
            ->where('gender', Gender::FEMALE->value)
            ->count();

        $undeterminedCount = LostPet::whereBetween('created_at', [$startDate, $endDate])
            ->where('gender', Gender::UNDETERMINED->value)
            ->count();
        $undeterminedCount += FoundPet::whereBetween('created_at', [$startDate, $endDate])
            ->where('gender', Gender::UNDETERMINED->value)
            ->count();

        // Average reporting delay
        $avgLostDelay = LostPet::whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('lost_at')
            ->whereNotNull('reported_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, lost_at, reported_at)) as avg_hours')
            ->value('avg_hours');

        $avgFoundDelay = FoundPet::whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('found_at')
            ->whereNotNull('reported_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, found_at, reported_at)) as avg_hours')
            ->value('avg_hours');

        // Calculate gender percentages
        $totalGender = $maleCount + $femaleCount + $undeterminedCount;
        $malePercent = $totalGender > 0 ? round(($maleCount / $totalGender) * 100, 1) : 0;
        $femalePercent = $totalGender > 0 ? round(($femaleCount / $totalGender) * 100, 1) : 0;
        $undeterminedPercent = $totalGender > 0 ? round(($undeterminedCount / $totalGender) * 100, 1) : 0;

        $this->data['mascotas'] = [
            'por_especie_perdidas' => $lostBySpecies,
            'por_especie_encontradas' => $foundBySpecies,
            'total_perros' => $totalDogs,
            'total_gatos' => $totalCats,
            'genero_macho' => $maleCount,
            'genero_hembra' => $femaleCount,
            'genero_indeterminado' => $undeterminedCount,
            'genero_macho_porcentaje' => $malePercent,
            'genero_hembra_porcentaje' => $femalePercent,
            'genero_indeterminado_porcentaje' => $undeterminedPercent,
            'tiempo_promedio_reporte_perdidas' => $avgLostDelay ? round($avgLostDelay / 24, 1) : null,
            'tiempo_promedio_reporte_encontradas' => $avgFoundDelay ? round($avgFoundDelay / 24, 1) : null,
        ];
    }

    /**
     * Collect sustainability data
     */
    protected function collectSustainabilityData(): void
    {
        $startDate = "{$this->year}-01-01 00:00:00";
        $endDate = "{$this->year}-12-31 23:59:59";

        // Count unique sponsors (users who created ads in this year)
        $sponsorsCount = Ad::whereBetween('created_at', [$startDate, $endDate])->count();

        // Fetch from insights JSON if available
        $this->data['sostenibilidad'] = [
            'cafecitos_recibidos' => $this->data['insights']['cafecitos_recibidos'] ?? null,
            'locales_con_calcos' => $this->data['insights']['locales_con_calcos'] ?? null,
            'sponsors' => $sponsorsCount,
        ];
    }

    /**
     * Collect monthly data for charts
     */
    protected function collectMonthlyData(): void
    {
        $months = [];
        $lostData = [];
        $foundData = [];
        $seenData = [];
        $reunitedDogsData = [];
        $reunitedCatsData = [];

        $monthNames = [
            'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun',
            'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic',
        ];

        for ($month = 1; $month <= 12; $month++) {
            $startDate = "{$this->year}-".str_pad($month, 2, '0', STR_PAD_LEFT).'-01 00:00:00';
            $endDate = date('Y-m-t 23:59:59', strtotime($startDate));

            // Ensure we don't go beyond current date
            if (strtotime($endDate) > time()) {
                $endDate = date('Y-m-d 23:59:59');
            }

            $months[] = $monthNames[$month - 1];

            $lostData[] = LostPet::whereBetween('created_at', [$startDate, $endDate])->count();
            $foundData[] = FoundPet::whereBetween('created_at', [$startDate, $endDate])->count();
            $seenData[] = app(PostCounts::class)->createdBetween(PetPostKind::Seen, Carbon::parse($startDate), Carbon::parse($endDate));

            // Reunited dogs
            $reunitedDogsData[] = LostPet::whereBetween('updated_at', [$startDate, $endDate])
                ->where('status', PostStatus::REUNITED->value)
                ->where('species', Species::DOG->value)
                ->count();

            // Reunited cats
            $reunitedCatsData[] = LostPet::whereBetween('updated_at', [$startDate, $endDate])
                ->where('status', PostStatus::REUNITED->value)
                ->where('species', Species::CAT->value)
                ->count();
        }

        // Calculate totals
        $totalLost = array_sum($lostData);
        $totalFound = array_sum($foundData);
        $totalSeen = array_sum($seenData);
        $totalReunitedDogs = array_sum($reunitedDogsData);
        $totalReunitedCats = array_sum($reunitedCatsData);

        $this->data['monthly'] = [
            'months' => $months,
            'lost' => $lostData,
            'found' => $foundData,
            'seen' => $seenData,
            'reunited_dogs' => $reunitedDogsData,
            'reunited_cats' => $reunitedCatsData,
            'total_lost' => $totalLost,
            'total_found' => $totalFound,
            'total_seen' => $totalSeen,
            'total_reunited_dogs' => $totalReunitedDogs,
            'total_reunited_cats' => $totalReunitedCats,
            'grand_total' => $totalLost + $totalFound + $totalSeen,
            'total_reunited' => $totalReunitedDogs + $totalReunitedCats,
        ];
    }

    /**
     * Load custom insights from JSON file
     */
    protected function loadInsights(): void
    {
        $insightsPath = $this->option('insights');

        if (! $insightsPath) {
            $this->data['insights'] = [];

            return;
        }

        if (! file_exists($insightsPath)) {
            $this->warn("Insights file not found: {$insightsPath}");
            $this->data['insights'] = [];

            return;
        }

        $json = file_get_contents($insightsPath);
        $insights = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('Invalid JSON in insights file: '.json_last_error_msg());
            $this->data['insights'] = [];

            return;
        }

        // Process sponsors to include logo paths
        if (isset($insights['sponsors']) && is_array($insights['sponsors'])) {
            $insights['sponsors'] = collect($insights['sponsors'])->map(function ($sponsor) {
                if (! empty($sponsor['logo'])) {
                    $logoPath = storage_path('app/reports/sponsors/'.$sponsor['logo']);
                    $sponsor['logoPath'] = $logoPath;
                    $sponsor['logoExists'] = file_exists($logoPath);
                } else {
                    $sponsor['logoPath'] = null;
                    $sponsor['logoExists'] = false;
                }

                return $sponsor;
            })->toArray();
        }

        $this->data['insights'] = $insights;
        $this->info('✓ Custom insights loaded successfully');
    }

    /**
     * Display the report
     */
    protected function displayReport(): void
    {
        // Header
        $this->info('═══════════════════════════════════════════════════════════════');
        $this->info("  REPORTE ANUAL {$this->year} - MISIÓN MASCOTA");
        $this->info('═══════════════════════════════════════════════════════════════');
        $this->newLine();

        // PROYECTO
        $this->line('🚀 <fg=cyan;options=bold>PROYECTO</>');
        if (! empty($this->data['insights']['proyecto'])) {
            $this->newLine();
            $this->line('<fg=gray>'.$this->data['insights']['proyecto'].'</>');
        }
        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Días funcionando', number_format($this->data['proyecto']['dias_funcionando']).' días'],
                ['Fecha de inicio', $this->data['proyecto']['fecha_inicio']],
                ['Testimonios recibidos en '.$this->year, number_format($this->data['proyecto']['testimonios'])],
            ]
        );
        $this->newLine();

        // COMUNIDAD
        $this->line('👥 <fg=green;options=bold>COMUNIDAD</>');
        if (! empty($this->data['insights']['comunidad'])) {
            $this->newLine();
            $this->line('<fg=gray>'.$this->data['insights']['comunidad'].'</>');
        }
        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Total de usuarios', number_format($this->data['comunidad']['total_usuarios'])],
                ['Nuevos usuarios en '.$this->year, number_format($this->data['comunidad']['nuevos_usuarios'])],
                ['Usuarios activos', number_format($this->data['comunidad']['usuarios_activos'])],
                ['Perfiles completos', number_format($this->data['comunidad']['perfiles_completos'])],
            ]
        );
        $this->newLine();

        // PUBLICACIONES
        $this->line('📝 <fg=yellow;options=bold>PUBLICACIONES</>');
        if (! empty($this->data['insights']['publicaciones'])) {
            $this->newLine();
            $this->line('<fg=gray>'.$this->data['insights']['publicaciones'].'</>');
        }
        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Total de publicaciones', number_format($this->data['publicaciones']['total'])],
                ['  → Mascotas perdidas', number_format($this->data['publicaciones']['perdidas'])],
                ['  → Mascotas encontradas', number_format($this->data['publicaciones']['encontradas'])],
                ['  → Avistajes rápidos', number_format($this->data['publicaciones']['avistajes_rapidos'])],
                ['Reencuentros', number_format($this->data['publicaciones']['reencuentros'])],
            ]
        );
        $this->newLine();

        // GEOGRAFÍA
        $this->line('🗺️  <fg=blue;options=bold>GEOGRAFÍA</>');
        if (! empty($this->data['insights']['geografia'])) {
            $this->newLine();
            $this->line('<fg=gray>'.$this->data['insights']['geografia'].'</>');
        }
        if (! empty($this->data['geografia']['top_provincias'])) {
            $provincias = array_map(function ($prov) {
                return [$prov['province'] ?? 'N/D', $prov['count']];
            }, $this->data['geografia']['top_provincias']);
            $this->table(['Provincia', 'Publicaciones'], $provincias);
        }
        $this->newLine();

        // MASCOTAS
        $this->line('🐾 <fg=magenta;options=bold>MASCOTAS</>');
        if (! empty($this->data['insights']['mascotas'])) {
            $this->newLine();
            $this->line('<fg=gray>'.$this->data['insights']['mascotas'].'</>');
        }
        $mascotasData = [];
        $mascotasData[] = ['Total de perros', number_format($this->data['mascotas']['total_perros'])];
        $mascotasData[] = ['Total de gatos', number_format($this->data['mascotas']['total_gatos'])];
        $mascotasData[] = ['Machos', number_format($this->data['mascotas']['genero_macho'])];
        $mascotasData[] = ['Hembras', number_format($this->data['mascotas']['genero_hembra'])];
        if ($this->data['mascotas']['genero_indeterminado'] > 0) {
            $mascotasData[] = ['Indeterminado', number_format($this->data['mascotas']['genero_indeterminado'])];
        }
        if ($this->data['mascotas']['tiempo_promedio_reporte_perdidas'] !== null) {
            $mascotasData[] = ['Tiempo promedio de reporte (perdidas)', $this->data['mascotas']['tiempo_promedio_reporte_perdidas'].' días'];
        }
        if ($this->data['mascotas']['tiempo_promedio_reporte_encontradas'] !== null) {
            $mascotasData[] = ['Tiempo promedio de reporte (encontradas)', $this->data['mascotas']['tiempo_promedio_reporte_encontradas'].' días'];
        }
        if (! empty($mascotasData)) {
            $this->table(['Métrica', 'Valor'], $mascotasData);
        }
        $this->newLine();

        // SOSTENIBILIDAD
        $this->line('💰 <fg=cyan;options=bold>SOSTENIBILIDAD</>');
        if (! empty($this->data['insights']['sostenibilidad'])) {
            $this->newLine();
            $this->line('<fg=gray>'.$this->data['insights']['sostenibilidad'].'</>');
        }
        $sostenibilidadData = [];
        if ($this->data['sostenibilidad']['cafecitos_recibidos'] !== null) {
            $sostenibilidadData[] = ['Cafecitos recibidos', number_format($this->data['sostenibilidad']['cafecitos_recibidos'])];
        } else {
            $sostenibilidadData[] = ['Cafecitos recibidos', 'Pendiente de implementar'];
        }
        if ($this->data['sostenibilidad']['locales_con_calcos'] !== null) {
            $sostenibilidadData[] = ['Locales exhibiendo calcos', number_format($this->data['sostenibilidad']['locales_con_calcos'])];
        } else {
            $sostenibilidadData[] = ['Locales exhibiendo calcos', 'Pendiente de implementar'];
        }
        $sostenibilidadData[] = ['Sponsors (Anuncios)', number_format($this->data['sostenibilidad']['sponsors'])];
        $this->table(['Métrica', 'Valor'], $sostenibilidadData);
    }

    /**
     * Export report to HTML
     */
    protected function exportHtml(): void
    {
        $html = view('reports.yearly-balance', [
            'year' => $this->year,
            'data' => $this->data,
        ])->render();

        $outputPath = $this->option('output') ?? storage_path('app/reports/');
        $filename = "yearly-balance-{$this->year}.html";
        $fullPath = $outputPath.$filename;

        // Ensure directory exists
        if (! is_dir($outputPath)) {
            mkdir($outputPath, 0755, true);
        }

        file_put_contents($fullPath, $html);

        $this->newLine();
        $this->info("HTML report saved to: {$fullPath}");
    }

    /**
     * Export report to PDF
     */
    protected function exportPdf(): void
    {
        $pdf = Pdf::loadView('reports.yearly-balance-pdf', [
            'year' => $this->year,
            'data' => $this->data,
        ])->setPaper('a4', 'portrait');

        $outputPath = $this->option('output') ?? storage_path('app/reports/');
        $filename = "yearly-balance-{$this->year}.pdf";
        $fullPath = $outputPath.$filename;

        // Ensure directory exists
        if (! is_dir($outputPath)) {
            mkdir($outputPath, 0755, true);
        }

        $pdf->save($fullPath);

        $this->newLine();
        $this->info("PDF report saved to: {$fullPath}");
    }
}
