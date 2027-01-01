<?php

use App\Http\Controllers\Site\AboutController;
use App\Http\Controllers\Site\ActivityMetricController;
use App\Http\Controllers\Site\AdClickController;
use App\Http\Controllers\Site\AdImpressionController;
use App\Http\Controllers\Site\CertificateToolController;
use App\Http\Controllers\Site\FaqController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PrivacyPolicyController;
use App\Http\Controllers\Site\QrPreviewController;
use App\Http\Controllers\Site\QrRedirectController;
use App\Http\Controllers\Site\QrToolController;
use App\Http\Controllers\Site\RobotsController;
use App\Http\Controllers\Site\ScreenRecorderToolController;
use App\Http\Controllers\Site\ShortLinkRedirectController;
use App\Http\Controllers\Site\ShortUrlToolController;
use App\Http\Controllers\Site\SitemapController;
use App\Http\Controllers\Site\SmartBoardJoinController;
use App\Http\Controllers\Site\SmartBoardPollResponseController;
use App\Http\Controllers\Site\SmartBoardSessionController;
use App\Http\Controllers\Site\SmartBoardToolController;
use App\Http\Controllers\Site\ToolAuthRedirectController;
use App\Http\Controllers\Site\TypingParticipationController;
use App\Http\Controllers\Site\TypingTrainerController;
use App\Http\Controllers\Site\WheelController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/about', AboutController::class)->name('about');
Route::get('/faqs', FaqController::class)->name('faqs.index');
Route::get('/privacy-policy', PrivacyPolicyController::class)->name('privacy-policy');
Route::get('/tools/wheel', WheelController::class)->name('tools.wheel');
Route::get('/q/{qrCode:public_code}', QrRedirectController::class)
    ->withTrashed()
    ->middleware('throttle:qr-redirect')
    ->name('qr.redirect');
Route::get('/tools/qr', QrToolController::class)->name('tools.qr');
Route::post('/tools/qr/render', QrPreviewController::class)
    ->middleware('throttle:120,1')
    ->name('tools.qr.render');
Route::get('/tools/certificates', CertificateToolController::class)->name('tools.certificates');
Route::get('/tools/short-url', ShortUrlToolController::class)->name('tools.short-url');
Route::get('/tools/smart-board', SmartBoardToolController::class)->name('tools.smart-board');
Route::get('/tools/typing-trainer', TypingTrainerController::class)->name('tools.typing-trainer');
Route::get('/typing/join', [TypingParticipationController::class, 'entry'])->name('typing.join');
Route::prefix('typing/play/{typingChallenge:public_code}')->name('typing.play.')->group(function (): void {
    Route::get('/', [TypingParticipationController::class, 'show'])->middleware('throttle:typing-entry')->name('show');
    Route::post('/join', [TypingParticipationController::class, 'join'])->middleware('throttle:typing-entry')->name('join');
    Route::post('/start', [TypingParticipationController::class, 'start'])->middleware('throttle:typing-actions')->name('start');
    Route::post('/attempts/{typingAttempt}/complete', [TypingParticipationController::class, 'complete'])->middleware('throttle:typing-actions')->name('complete');
});
Route::get('/tools/screen-recorder', ScreenRecorderToolController::class)->name('tools.screen-recorder');
Route::get('/board/join/{smartBoardSession:public_code}', SmartBoardJoinController::class)
    ->middleware('throttle:smart-board-join')
    ->name('smart-board.join');
Route::post('/smart-board-sessions', [SmartBoardSessionController::class, 'store'])
    ->middleware('throttle:smart-board-session-creation')
    ->name('smart-board-sessions.store');
Route::get('/smart-board-sessions/{smartBoardSession:public_code}', [SmartBoardSessionController::class, 'show'])
    ->middleware('throttle:smart-board-polling')
    ->name('smart-board-sessions.show');
Route::patch('/smart-board-sessions/{smartBoardSession:public_code}', [SmartBoardSessionController::class, 'update'])
    ->middleware('throttle:smart-board-session-updates')
    ->name('smart-board-sessions.update');
Route::delete('/smart-board-sessions/{smartBoardSession:public_code}', [SmartBoardSessionController::class, 'destroy'])
    ->middleware('throttle:smart-board-session-updates')
    ->name('smart-board-sessions.destroy');
Route::post('/smart-board-sessions/{smartBoardSession:public_code}/responses', SmartBoardPollResponseController::class)
    ->middleware('throttle:smart-board-responses')
    ->name('smart-board-sessions.responses.store');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/short/{shortLink:slug}', ShortLinkRedirectController::class)
    ->withTrashed()
    ->middleware('throttle:short-link-redirect')
    ->name('short-links.redirect');
Route::post('/c/{adCampaign}/open', AdClickController::class)
    ->middleware('throttle:120,1')
    ->name('ads.click');
Route::post('/c/{adCampaign}/view', AdImpressionController::class)
    ->middleware('throttle:120,1')
    ->name('ads.impression');
Route::post('/activity-metrics', ActivityMetricController::class)
    ->middleware('throttle:240,1')
    ->name('activity-metrics.store');

foreach (config('site.tools.auth_redirects') as $tool => $destination) {
    Route::get("/tools/{$tool}/auth/{action}", ToolAuthRedirectController::class)
        ->defaults('toolRoute', $destination)
        ->whereIn('action', ['login', 'register'])
        ->name($destination.'.auth');
}
