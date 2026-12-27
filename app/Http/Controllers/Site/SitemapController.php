<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Services\Site\SeoManager;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(SeoManager $seoManager): Response
    {
        abort_unless($seoManager->indexingAllowed(), 404);

        $urls = collect(SeoPage::cases())
            ->map(function (SeoPage $page) use ($seoManager): ?string {
                $seo = $seoManager->forPage($page);

                if (! $seo->allow_indexing || ! $seo->include_in_sitemap) {
                    return null;
                }

                $location = htmlspecialchars($seoManager->canonicalUrl($page, $seo), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $lastModified = $seo->updated_at ? '<lastmod>'.$seo->updated_at->toAtomString().'</lastmod>' : '';
                $changeFrequency = e($seo->sitemap_change_frequency);
                $priority = number_format($seo->sitemap_priority, 1);

                return "    <url><loc>{$location}</loc>{$lastModified}<changefreq>{$changeFrequency}</changefreq><priority>{$priority}</priority></url>";
            })
            ->filter()
            ->implode("\n");

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
{$urls}
</urlset>
XML;

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
