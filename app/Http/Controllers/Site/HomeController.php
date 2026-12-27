<?php

namespace App\Http\Controllers\Site;

use App\AdPlacement;
use App\Http\Controllers\Controller;
use App\SeoPage;
use App\Services\AdCampaignSelector;
use App\Services\SeoManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(
        Request $request,
        AdCampaignSelector $ads,
        SeoManager $seoManager,
    ): View|RedirectResponse {
        if ($request->filled('competition')) {
            return redirect()->route('tools.wheel', $request->only('competition'));
        }

        $seo = $seoManager->forPage(SeoPage::Home);
        $campaigns = [
            'top' => $ads->select(AdPlacement::Top),
            'side' => $ads->select(AdPlacement::Side),
            'bottom' => $ads->select(AdPlacement::Bottom),
        ];

        return view('public.home', compact('seo', 'campaigns'));
    }
}
