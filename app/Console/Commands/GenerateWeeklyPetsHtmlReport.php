<?php

namespace App\Console\Commands;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\QuickSightseeing;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Services\Reporting\Public\Weekly\ReportPetFormatter;
use App\Services\Reporting\Public\Weekly\WeeklyReportGenerator;
use App\Utils\Enums\Species;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Spatie\Activitylog\Models\Activity;

class GenerateWeeklyPetsHtmlReport extends Command
{
    protected $signature = 'report:weekly-pets-html {--from=} {--to=}';

    protected $description = 'Genera un reporte semanal en HTML de mascotas perdidas, encontradas y avistadas.';

    public function handle(): int
    {
        try {
            $generatedAt = now();
            $version = WeeklyReportGenerator::VERSION;

            $from = Carbon::parse($this->option('from') ?? now()->startOfWeek(Carbon::MONDAY));
            $to = Carbon::parse($this->option('to') ?? now()->endOfWeek(Carbon::SUNDAY));

            $this->info("📊 Generando parte semanal del {$from->toDateString()} al {$to->toDateString()}...");
            $this->line('   Filtros: Vigente + Actividad en el período (creado, actualizado, o con comentarios)');
            Log::info('Iniciando generación de parte semanal', [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'filters' => 'expires_at >= report_start AND (created OR updated OR has comments during range)',
            ]);

            $formatter = new ReportPetFormatter;

            // Lost Pets: All statuses, active during report period, with activity during report range
            $lostPets = LostPet::with(['petable', 'location', 'user'])
                ->where(function ($query) use ($from) {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>=', $from->startOfDay());
                })
                ->get()
                ->map(fn ($pet) => $formatter->format($pet, $from, $to))
                ->filter(fn ($pet) => $pet->has_activity);

            // Found Pets: All statuses, active during report period, with activity during report range
            $foundPets = FoundPet::with(['petable', 'location', 'user'])
                ->where(function ($query) use ($from) {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>=', $from->startOfDay());
                })
                ->get()
                ->map(fn ($pet) => $formatter->format($pet, $from, $to))
                ->filter(fn ($pet) => $pet->has_activity);

            // Seen Pets: Last 2 weeks of sightings, with activity during report range
            // Note: SeenPet doesn't have expires_at field, sightings don't expire
            $seenPets = SeenPet::with(['petable', 'location', 'user'])
                ->whereBetween('seen_at', [
                    $to->copy()->subWeeks(2)->startOfDay(),
                    $to->copy()->endOfDay(),
                ])
                ->get()
                ->map(fn ($pet) => $formatter->format($pet, $from, $to))
                ->filter(fn ($pet) => $pet->has_activity);

            // Quick Sightseeings: Last 2 weeks of quick sightings
            $quickSightseeings = QuickSightseeing::with(['user', 'formSubmission'])
                ->whereBetween('seen_at', [
                    $to->copy()->subWeeks(2)->startOfDay(),
                    $to->copy()->endOfDay(),
                ])
                ->get()
                ->map(fn ($sighting) => $formatter->formatQuickSightseeing($sighting, $from, $to))
                ->filter(fn ($sighting) => $sighting->has_activity);

            // Reunited Pets: Filter by created_at and format like other pets
            $reunitedPets = ReunitedPet::with(['lost.petable', 'lost.location', 'lost.user', 'found.petable', 'found.location', 'found.user'])
                ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
                ->get()
                ->map(function ($reunitedPet) use ($formatter, $from, $to) {
                    // Use the lost pet as base (or found if lost doesn't exist)
                    $basePet = $reunitedPet->lost ?? $reunitedPet->found;

                    if (! $basePet) {
                        return null;
                    }

                    // Format the base pet
                    $formatted = $formatter->format($basePet, $from, $to);

                    // Add reunited-specific data
                    $formatted->is_reunited = true;
                    $formatted->reunited_story = $reunitedPet->story;
                    $formatted->reunited_at = $reunitedPet->reunited_at;
                    $formatted->reunited_created_at = $reunitedPet->created_at;

                    // Add reference to the other pet (if exists)
                    if ($reunitedPet->lost && $reunitedPet->found) {
                        $formatted->reunited_lost_id = $reunitedPet->lost->petable_id;
                        $formatted->reunited_found_id = $reunitedPet->found->petable_id;
                    }

                    return $formatted;
                })
                ->filter() // Remove nulls
                ->values();

            $groupBySpeciesAndState = fn ($collection) => $collection->groupBy(function ($pet) {
                return Species::tryFrom($pet->species)?->value.'::'.($pet->location->state ?? 'N/D');
            });

            $speciesLabels = [
                Species::DOG->value => '🐶 Perros',
                Species::CAT->value => '🐱 Gatos',
            ];

            $lostCount = $lostPets->count();
            $foundCount = $foundPets->count();
            $seenCount = $seenPets->count();
            $quickSightseeingsCount = $quickSightseeings->count();
            $reunitedCount = $reunitedPets->count();

            $this->line('📋 Resumen:');
            $this->line("   • Perdidos: {$lostCount}");
            $this->line("   • Encontrados: {$foundCount}");
            $this->line("   • Avistados: {$seenCount}");
            $this->line("   • Avistamientos Rápidos: {$quickSightseeingsCount}");
            $this->line("   • Reencuentros: {$reunitedCount}");

            // Group QuickSightseeings by species only (no state information)
            $quickSightseeingsGrouped = $quickSightseeings->groupBy('species');

            $html = View::make('reports.weekly_pets_by_species', [
                'from' => $from,
                'to' => $to,
                'lostPetsGrouped' => $groupBySpeciesAndState($lostPets),
                'foundPetsGrouped' => $groupBySpeciesAndState($foundPets),
                'seenPetsGrouped' => $groupBySpeciesAndState($seenPets),
                'quickSightseeingsGrouped' => $quickSightseeingsGrouped,
                'reunitedPetsGrouped' => $groupBySpeciesAndState($reunitedPets),
                'activeLostCount' => $lostCount,
                'activeFoundCount' => $foundCount,
                'activeSeenCount' => $seenCount,
                'quickSightseeingsCount' => $quickSightseeingsCount,
                'reunitedCount' => $reunitedCount,
                'speciesLabels' => $speciesLabels,
                'generatedAt' => $generatedAt,
                'reportVersion' => $version,
            ])->render();

            $weekNumber = str_pad($to->weekOfYear, 2, '0', STR_PAD_LEFT);
            $filename = "parte_S{$weekNumber}.html";
            $filepath = "reports/{$filename}";

            Storage::disk('public')->put($filepath, $html);

            $fileSize = Storage::disk('public')->size($filepath);
            $fileSizeKb = round($fileSize / 1024, 2);

            $this->info('✅ Reporte generado exitosamente');
            $this->line("   📁 Archivo: storage/app/public/{$filepath}");
            $this->line("   📏 Tamaño: {$fileSizeKb} KB");
            $this->line('   🔗 URL: '.route('public.reports.show', ['filename' => "parte_S{$weekNumber}"]));

            // Track generation in activity log
            activity()
                ->withProperties([
                    'action' => 'generated_weekly_report',
                    'filename' => $filename,
                    'week_number' => $to->weekOfYear,
                    'date_range' => "{$from->toDateString()} al {$to->toDateString()}",
                    'stats' => [
                        'lost' => $lostCount,
                        'found' => $foundCount,
                        'seen' => $seenCount,
                        'quick_sightseeings' => $quickSightseeingsCount,
                        'reunited' => $reunitedCount,
                    ],
                    'file_size_kb' => $fileSizeKb,
                ])
                ->log("generó el parte semanal: {$filename}");

            Log::info('Parte semanal generado exitosamente', [
                'filename' => $filename,
                'stats' => [
                    'lost' => $lostCount,
                    'found' => $foundCount,
                    'seen' => $seenCount,
                    'quick_sightseeings' => $quickSightseeingsCount,
                    'reunited' => $reunitedCount,
                ],
            ]);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Error generando el reporte: {$e->getMessage()}");
            Log::error('Error generando parte semanal', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return Command::FAILURE;
        }
    }
}
