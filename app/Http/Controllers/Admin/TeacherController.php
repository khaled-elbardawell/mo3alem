<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TeacherStoreRequest;
use App\Models\User;
use App\Services\AdminAuditService;
use App\Services\MetricService;
use App\Services\TeacherInvitationService;
use App\UserRole;
use App\UserStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function create(): View
    {
        return view('admin.teachers.create');
    }

    public function store(
        TeacherStoreRequest $request,
        TeacherInvitationService $invitations,
        AdminAuditService $audit,
        MetricService $metrics,
    ): RedirectResponse {
        $teacher = User::query()->create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Str::random(64),
            'role' => UserRole::Teacher,
            'status' => UserStatus::Active,
        ]);

        $metrics->increment('registrations');
        $audit->record($request, 'teacher.created', $teacher, null, $teacher->toArray());
        $invitations->send($teacher);

        return redirect()->route('admin.users.index', ['role' => UserRole::Teacher->value])
            ->with('status', 'أُنشئ حساب المعلم وأُرسلت الدعوة.');
    }
}
