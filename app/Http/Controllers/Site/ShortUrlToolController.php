<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\SeoPage;
use App\Services\MetricService;
use App\Services\SeoManager;
use App\Services\VisitorIdentity;
use Illuminate\Http\Request;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class ShortUrlToolController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(
        Request $request,
        MetricService $metrics,
        SeoManager $seoManager,
        VisitorIdentity $visitors,
    ): View {
        $visitorIdentifier = $visitors->for($request);
        defer(fn () => $metrics->recordSiteVisit($visitorIdentifier));

        $shortLink = null;

        if ($request->filled('short_link') && $request->user()) {
            $shortLink = $request->user()->shortLinks()->findOrFail($request->integer('short_link'));
        }

        $seo = $seoManager->forPage(SeoPage::ShortUrl);

        return view('public.tools.short-url', compact('seo', 'shortLink'));
    }
}
