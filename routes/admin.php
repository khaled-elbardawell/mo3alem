<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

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
        Route::resource('faqs', Admin\FaqController::class)->except(['show']);
        Route::get('/privacy-policy', [Admin\PrivacyPolicyController::class, 'edit'])->name('privacy-policy.edit');
        Route::put('/privacy-policy', [Admin\PrivacyPolicyController::class, 'update'])->name('privacy-policy.update');
        Route::post('/privacy-policy/preview', [Admin\PrivacyPolicyController::class, 'preview'])
            ->middleware('throttle:60,1')
            ->name('privacy-policy.preview');
        Route::get('/settings', [Admin\SiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings/footer-links', [Admin\SiteSettingController::class, 'updateFooterLinks'])
            ->name('settings.footer-links.update');
        Route::get('/seo', [Admin\SeoSettingController::class, 'edit'])->name('seo.edit');
        Route::put('/seo/{page}', [Admin\SeoSettingController::class, 'update'])->name('seo.update');
        Route::get('/audit-logs', Admin\AuditLogController::class)->name('audit-logs');
    });
