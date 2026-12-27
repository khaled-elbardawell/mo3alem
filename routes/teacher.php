<?php

use App\Http\Controllers\Teacher;
use App\Http\Controllers\Teacher\CertificateBackgroundController;
use App\Http\Controllers\Teacher\CertificateController;
use App\Http\Controllers\Teacher\CompetitionController;
use App\Http\Controllers\Teacher\DashboardController;
use App\Http\Controllers\Teacher\QrCodeController;
use App\Http\Controllers\Teacher\QrLogoController;
use App\Http\Controllers\Teacher\ShortLinkController;
use App\Http\Controllers\Teacher\ShortLinkQrController;
use App\Http\Controllers\Teacher\ShortLinkQrDesignController;
use App\Http\Controllers\Teacher\SmartBoardAssetController;
use App\Http\Controllers\Teacher\SmartBoardController;
use App\Http\Controllers\Teacher\Workspace\CompetitionController as WorkspaceCompetitionController;
use App\Http\Controllers\Teacher\Workspace\CompetitionNameController;
use App\Http\Controllers\Teacher\Workspace\ShortLinkController as WorkspaceShortLinkController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active', 'password.changed'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard/competitions/{competition}', [WorkspaceCompetitionController::class, 'show'])
        ->name('user.competitions.show');
    Route::post('/dashboard/competitions/{competition}/names', [CompetitionNameController::class, 'store'])
        ->middleware('throttle:120,1')
        ->name('user.competitions.names.store');
    Route::delete('/dashboard/competitions/{competition}/names/{nameIndex}', [CompetitionNameController::class, 'destroy'])
        ->whereNumber('nameIndex')
        ->middleware('throttle:120,1')
        ->name('user.competitions.names.destroy');

    Route::get('/dashboard/links/{shortLink}', [WorkspaceShortLinkController::class, 'show'])
        ->name('user.short-links.show');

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
