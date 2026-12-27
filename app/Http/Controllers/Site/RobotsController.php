<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\General\Controller;
use App\Services\Site\SeoManager;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(SeoManager $seoManager): Response
    {
        $content = "User-agent: *\nAllow: /\n";

        if ($seoManager->indexingAllowed()) {
            $content .= 'Sitemap: '.$seoManager->routeUrl('sitemap')."\n";
        }

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
