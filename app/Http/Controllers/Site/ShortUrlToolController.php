<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Services\Site\SeoManager;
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

        return view('site.tools.short-url', compact('seo', 'shortLink'));
    }
}
