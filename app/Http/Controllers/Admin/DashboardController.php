<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\General\Controller;
use App\Models\AdCampaign;
use App\Models\Certificate;
use App\Models\Classroom;
use App\Models\Competition;
use App\Models\QrCode;
use App\Models\ShortLink;
use App\Models\SmartBoard;
use App\Models\Student;
use App\Models\TypingChallenge;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = CarbonImmutable::today();
        $metrics = [
            'users' => User::query()->count(),
            'classrooms' => Classroom::query()->count(),
            'students' => Student::query()->count(),
            'competitions' => Competition::query()->count(),
            'qr_codes' => QrCode::query()->count(),
            'certificates' => Certificate::query()->count(),
            'short_links' => ShortLink::query()->count(),
            'smart_boards' => SmartBoard::query()->count(),
            'typing_challenges' => TypingChallenge::query()->count(),
            'active_campaigns' => AdCampaign::query()->eligible()->count(),
        ];
        $recentUsers = User::query()
            ->latest('id')
            ->limit(config('admin.pagination.recent_users'))
            ->get(['id', 'name', 'role', 'status', 'created_at']);

        return view('admin.dashboard', compact('metrics', 'today', 'recentUsers'));
    }
}
