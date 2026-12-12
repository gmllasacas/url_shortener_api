<?php

namespace App\Repositories;

use App\Http\Traits\Helper;
use App\Jobs\CrawlUrlTitle;
use App\Models\ShortenedUrl;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShortenerRepository
{
    use Helper;

    private const BASE62_ALPHABET = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /**
     * Create a new shortened URL record or return an existing one.
     *
     * @param  array  $data
     * @return array
     */
    public function create(array $data): array
    {
        $existing = ShortenedUrl::where('url', $data['url'])->first();
        if ($existing) {
            return [
                'message' => 'URL already shorted',
                'route' => url('/shorted/' . $existing->route),
            ];
        }

        $shortenedUrl = DB::transaction(function () use ($data) {
            $record = ShortenedUrl::create([
                'route' => 'tmp_' . Str::uuid()->toString(),
                'url' => $data['url'],
            ]);

            $route = $this->encodeBase62($record->id);
            while (ShortenedUrl::where('route', $route)->exists()) {
                $route = $this->uniqidReal(8);
            }

            $record->route = $route;
            $record->save();

            return $record;
        });

        CrawlUrlTitle::dispatch($shortenedUrl);

        return [
            'message' => 'URL shorten successfully',
            'route' => url('/shorted/' . $shortenedUrl->route),
        ];
    }

    /**
     * Find a shortened URL by its route code and increment its hit counter.
     *
     * @param  string  $route
     * @return array
     *
     * @throws ModelNotFoundException
     */
    public function get(string $route): array
    {
        $shortenedUrl = ShortenedUrl::where('route', $route)->firstOrFail();
        $shortenedUrl->increment('hits');

        return [
            'url' => $shortenedUrl->url,
        ];
    }

    /**
     * Return the top N most frequently accessed shortened URLs.
     *
     * @param  int  $limit
     * @return Collection
     */
    public function listTop(int $limit = 100): Collection
    {
        return ShortenedUrl::orderBy('hits', 'desc')->take($limit)->get();
    }

    /**
     * Encode a positive integer into a compact Base62 string.
     *
     * @param  int  $id
     * @return string
     */
    private function encodeBase62(int $id): string
    {
        if ($id <= 0) {
            return '0';
        }

        $base = strlen(self::BASE62_ALPHABET);
        $encoded = '';

        while ($id > 0) {
            $encoded = self::BASE62_ALPHABET[$id % $base] . $encoded;
            $id = intdiv($id, $base);
        }

        return $encoded;
    }
}
