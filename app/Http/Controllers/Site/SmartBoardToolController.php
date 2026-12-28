<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Models\Classroom;
use App\Models\SmartBoard;
use App\Services\Site\SeoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SmartBoardToolController extends Controller
{
    public function __invoke(Request $request, SeoManager $seoManager): View
    {
        $smartBoard = null;

        if ($request->filled('board') && $request->user()) {
            $smartBoard = SmartBoard::query()->findOrFail($request->integer('board'));
            Gate::authorize('view', $smartBoard);
            $smartBoard->forceFill(['last_opened_at' => now()])->save();
        }

        $seo = $seoManager->forPage(SeoPage::SmartBoard);
        $canImportClassroom = $request->user()?->can('viewAny', Classroom::class) ?? false;
        $smartBoardConfig = [
            'authenticated' => (bool) $request->user(),
            'verified' => $request->user()?->hasVerifiedEmail() ?? false,
            'canSave' => Gate::allows('create', SmartBoard::class),
            'board' => $smartBoard?->only(['id', 'title', 'state', 'version']),
            'limits' => [
                'boards' => (int) config('teacher.resource_limits.smart_boards', 20),
                'widgets' => (int) config('teacher.resource_limits.smart_board_widgets', 40),
            ],
            'routes' => [
                'login' => route('tools.smart-board.auth', ['action' => 'login']),
                'register' => route('tools.smart-board.auth', ['action' => 'register']),
                'dashboard' => $request->user() ? route('dashboard', ['section' => 'boards']) : null,
                'boards' => $request->user() ? route('smart-boards.index') : null,
                'classrooms' => $canImportClassroom ? route('teacher.classrooms.index') : null,
                'classroomRoster' => $canImportClassroom ? route('teacher.classrooms.roster', ['classroom' => '__CLASSROOM__']) : null,
                'sessions' => route('smart-board-sessions.store'),
                'qrRender' => route('tools.qr.render'),
            ],
            'csrfToken' => csrf_token(),
        ];

        return view('site.tools.smart-board', compact('seo', 'smartBoardConfig'));
    }
}
