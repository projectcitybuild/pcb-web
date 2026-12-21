<?php

use Closure;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Log;
use Spatie\Sitemap\SitemapGenerator;

/**
 * Records what the sitemap use case configures instead of crawling the site.
 */
final class RecordingSitemapGenerator extends SitemapGenerator
{
    public ?string $crawledUrl = null;
    public ?string $writtenPath = null;
    public ?Throwable $failure = null;

    public function setUrl(string $urlToBeCrawled): static
    {
        $this->crawledUrl = $urlToBeCrawled;

        return parent::setUrl($urlToBeCrawled);
    }

    public function writeToFile(string|Closure $path): static
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        $this->writtenPath = $path;

        return $this;
    }

    public function maximumCrawlCount(): ?int
    {
        return $this->maximumCrawlCount;
    }

    public function crawls(string $url): bool
    {
        return ($this->shouldCrawl)($url);
    }
}

it('schedules the sitemap to be generated daily', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => str_contains($event->command, 'sitemap:generate'));

    expect($event)->not->toBeNull()
        ->and($event->attributes['admin_title'])->toBe('Generate sitemap')
        ->and($event->expression)->toBe('0 0 * * *');
});

it('crawls the site from the application URL into the public sitemap', function () {
    config(['app.url' => 'https://pcbmc.test']);
    $generator = new RecordingSitemapGenerator;
    app()->instance(SitemapGenerator::class, $generator);

    $this->artisan('sitemap:generate')->assertSuccessful();

    expect($generator->crawledUrl)->toBe('https://pcbmc.test')
        ->and($generator->writtenPath)->toBe(public_path('sitemap.xml'))
        ->and($generator->maximumCrawlCount())->toBe(50_000);
});

it('skips paginated listing URLs while crawling', function (string $url, bool $crawled) {
    $generator = new RecordingSitemapGenerator;
    app()->instance(SitemapGenerator::class, $generator);

    $this->artisan('sitemap:generate')->assertSuccessful();

    expect($generator->crawls($url))->toBe($crawled);
})->with([
    'a page without a query' => ['https://pcbmc.test/banlist', true],
    'a page with an unrelated query' => ['https://pcbmc.test/leaderboards?stat=blocks_placed', true],
    'a paginated page' => ['https://pcbmc.test/banlist?page=2', false],
    'a paginated page with other parameters' => ['https://pcbmc.test/banlist?sort=date&page=3', false],
]);

it('logs a failed crawl without failing the scheduled command', function () {
    $generator = new RecordingSitemapGenerator;
    $generator->failure = new RuntimeException('Crawl failed');
    app()->instance(SitemapGenerator::class, $generator);
    Log::spy();

    $this->artisan('sitemap:generate')->assertSuccessful();

    Log::shouldHaveReceived('error')
        ->with('Failed to generate sitemap.xml', Mockery::on(fn (array $context): bool => $context['exception'] === $generator->failure))
        ->once();
    Log::shouldNotHaveReceived('info', ['Generated sitemap.xml']);
});
