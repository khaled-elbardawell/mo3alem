<?php

use App\Http\Controllers\ActivityMetricController;
use App\Http\Controllers\AdClickController;
use App\Http\Controllers\AdImpressionController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\SocialAuthenticationController;
use App\Http\Controllers\Auth\TeacherInvitationController;
use App\Http\Controllers\CertificateAuthRedirectController;
use App\Http\Controllers\CertificateBackgroundController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\QrAuthRedirectController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\QrLogoController;
use App\Http\Controllers\QrPreviewController;
use App\Http\Controllers\QrRedirectController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\ShortLinkController;
use App\Http\Controllers\ShortLinkQrController;
use App\Http\Controllers\ShortLinkQrDesignController;
use App\Http\Controllers\ShortLinkRedirectController;
use App\Http\Controllers\ShortUrlAuthRedirectController;
use App\Http\Controllers\Site\CertificateToolController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\QrToolController;
use App\Http\Controllers\Site\ScreenRecorderToolController;
use App\Http\Controllers\Site\ShortUrlToolController;
use App\Http\Controllers\Site\SmartBoardToolController;
use App\Http\Controllers\Site\TypingTrainerController;
use App\Http\Controllers\Site\WheelController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SmartBoardAssetController;
use App\Http\Controllers\SmartBoardAuthRedirectController;
use App\Http\Controllers\SmartBoardController;
use App\Http\Controllers\SmartBoardJoinController;
use App\Http\Controllers\SmartBoardPollResponseController;
use App\Http\Controllers\SmartBoardSessionController;
use App\Http\Controllers\Teacher;
use App\Http\Controllers\TypingParticipationController;
use App\Http\Controllers\User\CompetitionController as UserCompetitionController;
use App\Http\Controllers\User\CompetitionNameController;
use App\Http\Controllers\User\ShortLinkController as UserShortLinkController;
use App\Http\Controllers\WheelAuthRedirectController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/tools/wheel', WheelController::class)->name('tools.wheel');
Route::get('/tools/wheel/auth/{action}', WheelAuthRedirectController::class)
    ->whereIn('action', ['login', 'register'])
    ->name('tools.wheel.auth');
Route::get('/q/{qrCode:public_code}', QrRedirectController::class)
    ->withTrashed()
    ->middleware('throttle:qr-redirect')
    ->name('qr.redirect');
Route::get('/tools/qr', QrToolController::class)->name('tools.qr');
Route::post('/tools/qr/render', QrPreviewController::class)
    ->middleware('throttle:120,1')
    ->name('tools.qr.render');
Route::get('/tools/qr/auth/{action}', QrAuthRedirectController::class)
    ->whereIn('action', ['login', 'register'])
    ->name('tools.qr.auth');
Route::get('/tools/certificates', CertificateToolController::class)->name('tools.certificates');
Route::get('/tools/short-url', ShortUrlToolController::class)->name('tools.short-url');
Route::get('/tools/short-url/auth/{action}', ShortUrlAuthRedirectController::class)
    ->whereIn('action', ['login', 'register'])
    ->name('tools.short-url.auth');
Route::get('/tools/smart-board', SmartBoardToolController::class)->name('tools.smart-board');
Route::get('/tools/smart-board/auth/{action}', SmartBoardAuthRedirectController::class)
    ->whereIn('action', ['login', 'register'])
    ->name('tools.smart-board.auth');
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
Route::get('/tools/certificates/auth/{action}', CertificateAuthRedirectController::class)
    ->whereIn('action', ['login', 'register'])
    ->name('tools.certificates.auth');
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

Route::middleware(['guest', 'throttle:social-authentication'])
    ->prefix('auth/{provider}')
    ->whereIn('provider', ['google'])
    ->group(function (): void {
        Route::get('/redirect', [SocialAuthenticationController::class, 'redirect'])
            ->name('social.redirect');
        Route::get('/callback', [SocialAuthenticationController::class, 'callback'])
            ->name('social.callback');
    });

Route::middleware(['guest', 'throttle:6,1'])->group(function (): void {
    Route::get('/teacher-invitation/{token}', [TeacherInvitationController::class, 'edit'])
        ->name('teacher-invitations.edit');
    Route::post('/teacher-invitation', [TeacherInvitationController::class, 'update'])
        ->name('teacher-invitations.update');
});

Route::middleware(['auth', 'active', 'password.changed'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard/competitions/{competition}', [UserCompetitionController::class, 'show'])
        ->name('user.competitions.show');
    Route::post('/dashboard/competitions/{competition}/names', [CompetitionNameController::class, 'store'])
        ->middleware('throttle:120,1')
        ->name('user.competitions.names.store');
    Route::delete('/dashboard/competitions/{competition}/names/{nameIndex}', [CompetitionNameController::class, 'destroy'])
        ->whereNumber('nameIndex')
        ->middleware('throttle:120,1')
        ->name('user.competitions.names.destroy');

    Route::get('/dashboard/links/{shortLink}', [UserShortLinkController::class, 'show'])
        ->name('user.short-links.show');

    Route::view('/profile', 'users.profile.edit')->name('profile.edit');

    Route::post('/qr-codes', [QrCodeController::class, 'store'])
        ->middleware('throttle:qr-code-creation')
        ->name('qr-codes.store');
    Route::get('/qr-codes/{qrCode}/logo', QrLogoController::class)->name('qr-codes.logo');
    Route::resource('qr-codes', QrCodeController::class)
        ->parameters(['qr-codes' => 'qrCode'])
        ->only(['index', 'show', 'update', 'destroy']);

    Route::post('/short-links', [ShortLinkController::class, 'store'])
        ->middleware(['verified', 'throttle:short-link-creation'])
        ->name('short-links.store');
    Route::get('/short-links/{shortLink}/qr', ShortLinkQrController::class)
        ->middleware('verified')
        ->name('short-links.qr');
    Route::patch('/short-links/{shortLink}/qr-design', ShortLinkQrDesignController::class)
        ->middleware('verified')
        ->name('short-links.qr-design.update');
    Route::patch('/short-links/{shortLink}/slug', [ShortLinkController::class, 'updateSlug'])
        ->middleware('verified')
        ->name('short-links.slug.update');
    Route::resource('short-links', ShortLinkController::class)
        ->parameters(['short-links' => 'shortLink'])
        ->only(['update', 'destroy'])
        ->middleware('verified');

    Route::post('/certificates', [CertificateController::class, 'store'])
        ->middleware('throttle:certificate-creation')
        ->name('certificates.store');
    Route::get('/certificates/{certificate}/background', CertificateBackgroundController::class)
        ->name('certificates.background');
    Route::resource('certificates', CertificateController::class)
        ->only(['index', 'show', 'update', 'destroy']);

    Route::post('/competitions', [CompetitionController::class, 'store'])
        ->middleware('throttle:competition-creation')
        ->name('competitions.store');
    Route::resource('competitions', CompetitionController::class)
        ->only(['index', 'show', 'update', 'destroy']);

    Route::post('/smart-boards/{smartBoard}/assets', [SmartBoardAssetController::class, 'store'])
        ->name('smart-boards.assets.store');
    Route::get('/smart-board-assets/{smartBoardAsset}', [SmartBoardAssetController::class, 'show'])
        ->name('smart-board-assets.show');
    Route::delete('/smart-board-assets/{smartBoardAsset}', [SmartBoardAssetController::class, 'destroy'])
        ->name('smart-board-assets.destroy');
    Route::post('/smart-boards', [SmartBoardController::class, 'store'])
        ->middleware('throttle:smart-board-creation')
        ->name('smart-boards.store');
    Route::resource('smart-boards', SmartBoardController::class)
        ->parameters(['smart-boards' => 'smartBoard'])
        ->only(['index', 'show', 'update', 'destroy']);
});

Route::prefix('teacher')
    ->name('teacher.')
    ->middleware(['auth', 'active', 'password.changed', 'teacher'])
    ->group(function (): void {
        Route::prefix('typing')->name('typing.')->group(function (): void {
            Route::get('/', [Teacher\TypingChallengeController::class, 'index'])->name('index');
            Route::get('/create', [Teacher\TypingChallengeController::class, 'create'])->name('create');
            Route::post('/', [Teacher\TypingChallengeController::class, 'store'])->middleware('throttle:typing-creation')->name('store');
            Route::get('/students/{student}', [Teacher\TypingChallengeController::class, 'student'])->withTrashed()->name('student');
            Route::get('/{typingChallenge}', [Teacher\TypingChallengeController::class, 'show'])->name('show');
            Route::get('/{typingChallenge}/export', [Teacher\TypingChallengeController::class, 'export'])->name('export');
            Route::get('/{typingChallenge}/cards', [Teacher\TypingChallengeController::class, 'cards'])->name('cards');
            Route::post('/{typingChallenge}/close', [Teacher\TypingChallengeController::class, 'close'])->name('close');
            Route::post('/{typingChallenge}/participants/{typingParticipant}/code', [Teacher\TypingChallengeController::class, 'rotate'])->name('rotate');
        });
        Route::patch('classrooms/{classroom}/restore', [Teacher\ClassroomController::class, 'restore'])->withTrashed()->name('classrooms.restore');
        Route::resource('classrooms', Teacher\ClassroomController::class)->except(['create', 'edit']);
        Route::get('classrooms/{classroom}/roster', Teacher\Classrooms\RosterController::class)
            ->middleware('throttle:60,1')
            ->name('classrooms.roster');
        Route::post('classrooms/{classroom}/students', [Teacher\StudentController::class, 'store'])->name('classrooms.students.store');
        Route::post('classrooms/{classroom}/students/attach', [Teacher\ClassroomStudentController::class, 'store'])->name('classrooms.students.attach');
        Route::get('classrooms/{classroom}/students/{student}/edit', [Teacher\StudentController::class, 'edit'])->name('classrooms.students.edit');
        Route::put('classrooms/{classroom}/students/{student}', [Teacher\StudentController::class, 'update'])->name('classrooms.students.update');
        Route::delete('classrooms/{classroom}/students/{student}', [Teacher\ClassroomStudentController::class, 'destroy'])->name('classrooms.students.destroy');
        Route::post('classrooms/{classroom}/import', Teacher\StudentImportController::class)->middleware('throttle:10,60')->name('classrooms.import');
        Route::patch('students/{student}/restore', [Teacher\StudentController::class, 'restore'])->withTrashed()->name('students.restore');
        Route::delete('students/{student}', [Teacher\StudentController::class, 'destroy'])->name('students.destroy');
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'password.changed', 'admin'])
    ->group(function (): void {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::patch('/users/{user}/restore', [Admin\UserController::class, 'restore'])
            ->withTrashed()
            ->name('users.restore');
        Route::resource('users', Admin\UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
            ->withTrashed();
        Route::get('/teachers/create', [Admin\TeacherController::class, 'create'])->name('teachers.create');
        Route::post('/teachers', [Admin\TeacherController::class, 'store'])->name('teachers.store');
        Route::post('/users/{user}/invite', Admin\TeacherInvitationController::class)->name('users.invite');

        Route::patch('/ad-campaigns/{adCampaign}/restore', [Admin\AdCampaignController::class, 'restore'])
            ->withTrashed()
            ->name('ad-campaigns.restore');
        Route::resource('ad-campaigns', Admin\AdCampaignController::class)
            ->parameters(['ad-campaigns' => 'adCampaign'])
            ->except(['show'])
            ->withTrashed();

        Route::patch('/qr-templates/{qrTemplate}/restore', [Admin\QrTemplateController::class, 'restore'])
            ->withTrashed()
            ->name('qr-templates.restore');
        Route::resource('qr-templates', Admin\QrTemplateController::class)
            ->parameters(['qr-templates' => 'qrTemplate'])
            ->except(['show'])
            ->withTrashed();

        Route::patch('/certificate-templates/{certificateTemplate}/restore', [Admin\CertificateTemplateController::class, 'restore'])
            ->withTrashed()
            ->name('certificate-templates.restore');
        Route::resource('certificate-templates', Admin\CertificateTemplateController::class)
            ->parameters(['certificate-templates' => 'certificateTemplate'])
            ->except(['show'])
            ->withTrashed();

        Route::patch('/typing-lessons/{typingLesson}/restore', [Admin\TypingLessonController::class, 'restore'])
            ->withTrashed()
            ->name('typing-lessons.restore');
        Route::resource('typing-lessons', Admin\TypingLessonController::class)
            ->parameters(['typing-lessons' => 'typingLesson'])
            ->except(['show'])
            ->withTrashed();

        Route::patch('/typing-lessons/{typingLesson}/passages/{passage}/restore', [Admin\TypingLessonPassageController::class, 'restore'])
            ->scopeBindings()
            ->withTrashed()
            ->name('typing-lessons.passages.restore');
        Route::scopeBindings()->group(function (): void {
            Route::get('/typing-lessons/{typingLesson}/passages/create', [Admin\TypingLessonPassageController::class, 'create'])
                ->name('typing-lessons.passages.create');
            Route::post('/typing-lessons/{typingLesson}/passages', [Admin\TypingLessonPassageController::class, 'store'])
                ->name('typing-lessons.passages.store');
            Route::get('/typing-lessons/{typingLesson}/passages/{passage}/edit', [Admin\TypingLessonPassageController::class, 'edit'])
                ->name('typing-lessons.passages.edit');
            Route::put('/typing-lessons/{typingLesson}/passages/{passage}', [Admin\TypingLessonPassageController::class, 'update'])
                ->name('typing-lessons.passages.update');
            Route::delete('/typing-lessons/{typingLesson}/passages/{passage}', [Admin\TypingLessonPassageController::class, 'destroy'])
                ->name('typing-lessons.passages.destroy');
        });

        Route::post('/api-clients/{apiClient}/token', [Admin\ApiClientController::class, 'rotateToken'])
            ->name('api-clients.token.rotate');
        Route::delete('/api-clients/{apiClient}/tokens', [Admin\ApiClientController::class, 'revokeTokens'])
            ->name('api-clients.tokens.revoke');
        Route::resource('api-clients', Admin\ApiClientController::class)
            ->parameters(['api-clients' => 'apiClient'])
            ->only(['index', 'create', 'store', 'edit', 'update']);

        Route::get('/analytics', Admin\AnalyticsController::class)->name('analytics');
        Route::get('/settings', [Admin\SiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings/footer-links', [Admin\SiteSettingController::class, 'updateFooterLinks'])
            ->name('settings.footer-links.update');
        Route::get('/seo', [Admin\SeoSettingController::class, 'edit'])->name('seo.edit');
        Route::put('/seo/{page}', [Admin\SeoSettingController::class, 'update'])->name('seo.update');
        Route::get('/audit-logs', Admin\AuditLogController::class)->name('audit-logs');
    });
