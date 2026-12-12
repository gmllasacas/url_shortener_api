<?php

namespace App\Jobs;

use App\Models\ShortenedUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CrawlUrlTitle implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @var ShortenedUrl
     */
    protected $shortenedUrl;

    /**
     * Create a new job instance.
     *
     * @param  ShortenedUrl  $shortenedUrl
     * @return void
     */
    public function __construct(ShortenedUrl $shortenedUrl)
    {
        $this->shortenedUrl = $shortenedUrl;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        try {
            $response = Http::timeout(5)->get($this->shortenedUrl->url);
            if (!$response->successful()) {
                return;
            }

            if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $response->body(), $matches)) {
                $decoded = html_entity_decode(trim($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $title = preg_replace('/\s+/', ' ', $decoded);

                if ($title !== '') {
                    $this->shortenedUrl->update([
                        'title' => mb_substr($title, 0, 1000),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to crawl URL title', [
                'shortened_url_id' => $this->shortenedUrl->id,
                'url' => $this->shortenedUrl->url,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
