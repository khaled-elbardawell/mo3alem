<?php

use App\Http\Controllers\General\Auth\SocialAuthenticationController;
use App\Http\Controllers\General\Auth\TeacherInvitationController;
use Illuminate\Support\Facades\Route;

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
    Route::view('/profile', 'general.profile.edit')->name('profile.edit');
});
