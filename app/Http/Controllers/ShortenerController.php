<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShortenerRequest;
use App\Http\Resources\ShortenedUrlCollection;
use App\Http\Traits\Helper;
use App\Repositories\ShortenerRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShortenerController extends Controller
{
    use Helper;

    /**
     * @var ShortenerRepository
     */
    protected $shortener_repository;

    /**
     * ShortenerController constructor.
     *
     * @param ShortenerRepository $shortener_repository
     */
    public function __construct(ShortenerRepository $shortener_repository)
    {
        $this->shortener_repository = $shortener_repository;
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreShortenerRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreShortenerRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $data = $this->shortener_repository->create($validated);

            return $this->onSuccess(
                $data['route'],
                $data['message']
            );
        } catch (\Throwable $e) {
            Log::error('Error shortening URL', ['error' => $e->getMessage()]);

            return $this->onError(500, 'Failed to shorten URL');
        }
    }

    /**
     * Redirect to the original URL for a shortened route.
     *
     * @param  string  $route
     * @return \Illuminate\Http\RedirectResponse
     */
    public function get(string $route)
    {
        try {
            $data = $this->shortener_repository->get($route);

            return redirect($data['url']);
        } catch (ModelNotFoundException $e) {
            abort(404);
        } catch (\Throwable $e) {
            Log::error('Error redirecting shortened URL', ['route' => $route, 'error' => $e->getMessage()]);
            abort(500);
        }
    }

    /**
     * List the top 100 most frequently accessed shortened URLs.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function list(Request $request): JsonResponse
    {
        try {
            $shortenedUrls = $this->shortener_repository->listTop(100);

            return (new ShortenedUrlCollection($shortenedUrls))->response()->setStatusCode(200);
        } catch (\Throwable $e) {
            Log::error('Error listing shortened URLs', ['error' => $e->getMessage()]);

            return $this->onError(500, 'Failed to retrieve shortened URLs');
        }
    }
}
