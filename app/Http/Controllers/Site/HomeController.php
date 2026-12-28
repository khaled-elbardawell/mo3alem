<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site\AdPlacement;
use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Models\Faq;
use App\Services\Site\AdCampaignSelector;
use App\Services\Site\SeoManager;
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

        $faqs = Faq::query()->active()->ordered()->get(['question', 'answer']);

        return view('site.home', compact('seo', 'campaigns', 'faqs'));
    }
}
