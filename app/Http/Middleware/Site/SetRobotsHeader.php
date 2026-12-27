<?php

namespace App\Http\Middleware\Site;

use App\Services\Site\SeoManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetRobotsHeader
{
    public function __construct(private SeoManager $seoManager) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->seoManager->indexingAllowed() || ! $response->headers->has('X-Robots-Tag')) {
            $response->headers->set('X-Robots-Tag', $response->isSuccessful()
                ? $this->seoManager->robots($request)
                : 'noindex,nofollow');
        }

        return $response;
    }
}
