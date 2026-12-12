<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Activitylog\Models\Activity;

class ShowReportAnalytics extends Command
{
    protected $signature = 'reports:analytics {--limit=20 : Number of records to show} {--report= : Filter by specific report filename}';

    protected $description = 'Display analytics for report access';

    public function handle(): void
    {
        $limit = (int) $this->option('limit');
        $reportFilter = $this->option('report');

        $this->info('📊 Report Access Analytics');
        $this->newLine();

        // Index page views
        $indexViews = Activity::where('description', 'Viewed reports index page')
            ->count();

        $this->line("📋 <fg=cyan>Index Page Views:</> <fg=white>{$indexViews}</>");
        $this->newLine();

        // Individual report views
        $query = Activity::where('description', 'like', 'Viewed report:%');

        if ($reportFilter) {
            $query->where('properties->report_filename', $reportFilter);
        }

        $totalReportViews = $query->count();
        $this->line("📄 <fg=cyan>Total Individual Report Views:</> <fg=white>{$totalReportViews}</>");
        $this->newLine();

        // Most viewed reports
        $this->line('<fg=yellow>🏆 Most Viewed Reports:</>');
        $mostViewed = Activity::where('description', 'like', 'Viewed report:%')
            ->get()
            ->groupBy('properties.report_filename')
            ->map(fn ($items) => [
                'filename' => $items->first()->properties['report_filename'] ?? 'Unknown',
                'views' => $items->count(),
                'date_range' => $items->first()->properties['date_range'] ?? 'N/A',
            ])
            ->sortByDesc('views')
            ->take(10);

        $this->table(
            ['Report', 'Date Range', 'Views'],
            $mostViewed->map(fn ($item) => [
                $item['filename'],
                $item['date_range'],
                $item['views'],
            ])
        );

        $this->newLine();

        // Recent accesses
        $this->line('<fg=yellow>🕐 Recent Report Accesses:</>');

        $recentQuery = Activity::where('description', 'like', 'Viewed report:%');

        if ($reportFilter) {
            $recentQuery->where('properties->report_filename', $reportFilter);
        }

        $recent = $recentQuery
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        $this->table(
            ['Time', 'Report', 'IP Address', 'User Agent (truncated)'],
            $recent->map(fn ($activity) => [
                $activity->created_at->format('Y-m-d H:i:s'),
                $activity->properties['report_filename'] ?? 'N/A',
                $activity->properties['ip_address'] ?? 'N/A',
                substr($activity->properties['user_agent'] ?? 'N/A', 0, 50).'...',
            ])
        );

        // Unique visitors
        $this->newLine();
        $uniqueIps = Activity::where('description', 'like', 'Viewed report:%')
            ->get()
            ->pluck('properties.ip_address')
            ->unique()
            ->count();

        $this->line("👥 <fg=cyan>Unique IP Addresses:</> <fg=white>{$uniqueIps}</>");
    }
}
