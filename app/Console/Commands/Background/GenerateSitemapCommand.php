<?php

namespace App\Console\Commands\Background;

use App\Services\Sitemap\SitemapBuilder;
use Illuminate\Console\Command;
use Spatie\Crawler\Crawler;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapGenerator;

class GenerateSitemapCommand extends Command
{
    public const MAXIMUM_CRAWL_DEPTH = 3;

    /**
     * El crawler recorre nuestro propio sitio por HTTP: cada pedido consume un
     * worker de PHP-FPM y una conexión a MySQL. Sin límites saturaba el pool y
     * el sitio quedaba sin capacidad para el tráfico real mientras corría.
     */
    public const CRAWL_CONCURRENCY = 1;

    public const DELAY_BETWEEN_REQUESTS_MS = 250;

    public const MAXIMUM_CRAWL_COUNT = 5000;

    public const MAXIMUM_CRAWL_SECONDS = 1800;

    /**
     * Límite del formato: más URLs que esto exigen un índice de sitemaps.
     */
    public const MAXIMUM_URLS_PER_SITEMAP = 50000;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sitemap:generate
                            {--crawl : Además, recorrer el sitio por HTTP para descubrir páginas sueltas (uso manual: carga nuestro propio servidor)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate sitemap from the database';

    public function handle(SitemapBuilder $builder): int
    {
        $path = storage_path('app/public/sitemap.xml');

        $sitemap = $builder->build();

        $this->info(count($sitemap->getTags()).' URLs from the database.');

        if ($this->option('crawl')) {
            $this->mergeCrawledUrls($sitemap);
        }

        $total = count($sitemap->getTags());

        if ($total > self::MAXIMUM_URLS_PER_SITEMAP) {
            $this->warn("Sitemap has {$total} URLs, over the ".self::MAXIMUM_URLS_PER_SITEMAP.' limit. It needs to be split into a sitemap index.');
        }

        $sitemap->writeToFile($path);

        $this->info("Sitemap generated at: {$path} ({$total} URLs)");

        return self::SUCCESS;
    }

    /**
     * Descubrimiento por HTTP. No corre en el schedule: sirve para auditar a
     * mano si quedó alguna página pública que la base no conoce.
     */
    private function mergeCrawledUrls(Sitemap $sitemap): void
    {
        $this->warn('Crawling '.config('app.url').' over HTTP. This loads the site itself.');

        $crawled = SitemapGenerator::create(config('app.url'))
            ->configureCrawler(fn (Crawler $crawler) => $this->configureCrawler($crawler))
            ->getSitemap();

        $added = 0;

        foreach ($crawled->getTags() as $tag) {
            if ($sitemap->hasUrl($tag->url)) {
                continue;
            }

            $sitemap->add($tag);
            $added++;
            $this->line("Discovered by crawl: {$tag->url}");
        }

        $this->info("{$added} URL(s) added by the crawl.");
    }

    public function configureCrawler(Crawler $crawler): void
    {
        $crawler->depth(self::MAXIMUM_CRAWL_DEPTH)
            ->concurrency(self::CRAWL_CONCURRENCY)
            ->delay(self::DELAY_BETWEEN_REQUESTS_MS)
            ->limit(self::MAXIMUM_CRAWL_COUNT)
            ->timeLimit(self::MAXIMUM_CRAWL_SECONDS);
    }
}
