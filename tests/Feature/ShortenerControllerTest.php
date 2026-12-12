<?php

namespace Tests\Feature;

use App\Jobs\CrawlUrlTitle;
use App\Models\ShortenedUrl;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/**
 * Run these specific tests:
 * php artisan test tests/Feature/ShortenerControllerTest.php
 *
 * @package Tests\Feature\
 */
class ShortenerControllerTest extends TestApi
{
    /**
     * API endpoint
     */
    const ENDPOINT_SHORTENER = 'api/shortener';
    const WEB_ROUTE = '/shorted';

    /**
     * Return mock data for a shortened URL.
     *
     * @return array
     */
    private function getNewShortenedUrlMockData(): array
    {
        return [
            'route' => 'd90b568f',
            'url' => 'https://www.bing.com/',
            'title' => null,
            'hits' => 100,
        ];
    }

    /**
     * @test
     *
     * @return void
     */
    public function register_a_new_shortened_url()
    {
        Http::fake([
            '*' => Http::response('<html><head><title>Google Search</title></head></html>', 200),
        ]);

        $newData = [
            'url' => 'https://www.google.com/search?q=test&pws=0&gl=us&gws_rd=cr/',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->getToken())
            ->json('POST', self::ENDPOINT_SHORTENER, $newData);

        $response->assertStatus(200);
        $response->assertJsonPath('message', 'URL shorten successfully');

        $record = ShortenedUrl::where('url', $newData['url'])->first();
        $this->assertNotNull($record);
        $this->assertSame('Google Search', $record->title);
    }

    /**
     * @test
     *
     * @return void
     */
    public function register_an_already_shortened_url()
    {
        Queue::fake();
        ShortenedUrl::create($this->getNewShortenedUrlMockData());

        $newData = [
            'url' => 'https://www.bing.com/',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->getToken())
            ->json('POST', self::ENDPOINT_SHORTENER, $newData);

        $response->assertStatus(200);
        $response->assertJsonPath('message', 'URL already shorted');
        Queue::assertNothingPushed();
    }

    /**
     * @test
     *
     * @return void
     */
    public function store_rejects_invalid_or_non_http_urls()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->getToken())
            ->json('POST', self::ENDPOINT_SHORTENER, ['url' => 'ftp://example.com/file']);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors' => ['url']]);
    }

    /**
     * @test
     *
     * @return void
     */
    public function get_a_shortened_url_redirect_and_increment_hits()
    {
        $shortenedUrl = ShortenedUrl::create($this->getNewShortenedUrlMockData());

        $response = $this->get(self::WEB_ROUTE . '/d90b568f');

        $response->assertStatus(302);
        $response->assertRedirect('https://www.bing.com/');
        $this->assertSame(101, $shortenedUrl->fresh()->hits);
    }

    /**
     * @test
     *
     * @return void
     */
    public function show_not_found_on_a_incorrect_shortened_url()
    {
        ShortenedUrl::create($this->getNewShortenedUrlMockData());

        $response = $this->get(self::WEB_ROUTE . '/d90b0000');

        $response->assertStatus(404);
    }

    /**
     * @test
     *
     * @return void
     */
    public function list_top_shortened_urls_ordered_by_hits()
    {
        ShortenedUrl::create([
            'route' => 'low1',
            'url' => 'https://low.example.com/',
            'title' => 'Low',
            'hits' => 5,
        ]);
        ShortenedUrl::create([
            'route' => 'high1',
            'url' => 'https://high.example.com/',
            'title' => 'High',
            'hits' => 250,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->getToken())
            ->json('GET', self::ENDPOINT_SHORTENER);

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.url', 'https://high.example.com/');
        $response->assertJsonPath('data.0.title', 'High');
        $response->assertJsonPath('data.0.hits', 250);
    }

    /**
     * @test
     *
     * @return void
     */
    public function unauthenticated_requests_to_shortener_api_are_rejected()
    {
        $this->json('GET', self::ENDPOINT_SHORTENER)->assertStatus(401);
        $this->json('POST', self::ENDPOINT_SHORTENER, ['url' => 'https://example.com'])->assertStatus(401);
    }
}
