<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Services\Site\SeoManager;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __invoke(SeoManager $seoManager): View
    {
        return view('site.about', ['seo' => $seoManager->forPage(SeoPage::About)]);
    }
}
