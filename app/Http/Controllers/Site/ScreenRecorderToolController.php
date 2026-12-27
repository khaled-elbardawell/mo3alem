<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Services\Site\SeoManager;
use Illuminate\View\View;

class ScreenRecorderToolController extends Controller
{
    public function __invoke(SeoManager $seoManager): View
    {
        $seo = $seoManager->forPage(SeoPage::ScreenRecorder);
        $screenRecorderConfig = [
            'schemaVersion' => 1,
            'limits' => [
                'maxDurationSeconds' => 3600,
                'maxWidth' => 1920,
                'maxHeight' => 1080,
                'maxFps' => 30,
            ],
            'exportPresets' => [
                '720p' => ['width' => 1280, 'height' => 720, 'videoBitrate' => 4_000_000],
                '1080p' => ['width' => 1920, 'height' => 1080, 'videoBitrate' => 8_000_000],
            ],
            'aspectRatios' => ['16:9', '9:16', '1:1', '4:3'],
            'audioBitrate' => 192_000,
        ];

        return view('site.tools.screen-recorder', compact('seo', 'screenRecorderConfig'));
    }
}
