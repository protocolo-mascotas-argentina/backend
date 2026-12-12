<?php

namespace Tests\Unit;

use App\Console\Commands\Background\GenerateSitemapCommand;
use GuzzleHttp\RequestOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Crawler\Crawler;
use Tests\TestCase;

#[CoversClass(GenerateSitemapCommand::class)]
class GenerateSitemapCommandTest extends TestCase
{
    public function test_it_limits_the_crawl_depth_using_the_current_crawler_api(): void
    {
        $crawler = Crawler::create('https://example.test');

        (new GenerateSitemapCommand)->configureCrawler($crawler);

        $this->assertSame(GenerateSitemapCommand::MAXIMUM_CRAWL_DEPTH, $crawler->getMaximumDepth());
    }

    public function test_it_throttles_the_crawler_so_it_does_not_saturate_our_own_site(): void
    {
        $crawler = Crawler::create('https://example.test');

        (new GenerateSitemapCommand)->configureCrawler($crawler);

        $concurrency = (new \ReflectionProperty(Crawler::class, 'concurrency'))->getValue($crawler);

        $this->assertSame(GenerateSitemapCommand::CRAWL_CONCURRENCY, $concurrency);
        $this->assertSame(1, $concurrency, 'The crawler must issue one request at a time.');
        $this->assertSame(
            GenerateSitemapCommand::DELAY_BETWEEN_REQUESTS_MS * 1000,
            $crawler->getDelayBetweenRequests(),
            'delay() takes milliseconds, but the crawler stores microseconds.'
        );
    }

    public function test_it_caps_the_crawl_so_a_runaway_page_graph_cannot_run_forever(): void
    {
        $crawler = Crawler::create('https://example.test');

        (new GenerateSitemapCommand)->configureCrawler($crawler);

        $this->assertSame(GenerateSitemapCommand::MAXIMUM_CRAWL_COUNT, $crawler->getTotalCrawlLimit());
        $this->assertSame(GenerateSitemapCommand::MAXIMUM_CRAWL_SECONDS, $crawler->getTotalExecutionTimeLimit());
    }

    public function test_the_crawler_does_not_ask_for_a_session_cookie_on_every_url(): void
    {
        $this->assertFalse(config('sitemap.guzzle_options.'.RequestOptions::COOKIES));
    }
}
