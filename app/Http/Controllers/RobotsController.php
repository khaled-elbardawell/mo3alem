<?php

namespace App\Http\Controllers;

use App\Services\SeoManager;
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
