<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Models\SiteSetting;
use App\Services\General\MarkdownRenderer;
use App\Services\Site\SeoManager;
use Illuminate\View\View;

class PrivacyPolicyController extends Controller
{
    public function __invoke(MarkdownRenderer $markdown, SeoManager $seoManager): View
    {
        $setting = SiteSetting::query()->where('key', SiteSetting::SITE_KEY)->first();

        return view('site.privacy-policy', [
            'contentHtml' => $markdown->render($setting?->privacy_policy ?? ''),
            'updatedAt' => $setting?->privacy_policy_updated_at,
            'seo' => $seoManager->forPage(SeoPage::PrivacyPolicy),
        ]);
    }
}
