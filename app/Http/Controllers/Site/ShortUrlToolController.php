<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\SeoPage;
use App\Services\SeoManager;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShortUrlToolController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(
        Request $request,
        SeoManager $seoManager,
    ): View {
        $shortLink = null;

        if ($request->filled('short_link') && $request->user()) {
            $shortLink = $request->user()->shortLinks()->findOrFail($request->integer('short_link'));
        }

        $seo = $seoManager->forPage(SeoPage::ShortUrl);

        return view('public.tools.short-url', compact('seo', 'shortLink'));
    }
}
