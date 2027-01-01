<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Models\Faq;
use App\Services\Site\SeoManager;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function __invoke(SeoManager $seoManager): View
    {
        return view('site.faqs', [
            'faqs' => Faq::query()->active()->ordered()->get(['question', 'answer']),
            'seo' => $seoManager->forPage(SeoPage::Faq),
        ]);
    }
}
