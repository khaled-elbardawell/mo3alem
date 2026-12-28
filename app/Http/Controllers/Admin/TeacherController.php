<?php

namespace App\Http\Controllers\Admin;

use App\Enums\General\UserRole;
use App\Enums\General\UserStatus;
use App\Http\Controllers\General\Controller;
use App\Http\Requests\Admin\TeacherStoreRequest;
use App\Models\User;
use App\Services\Admin\AdminAuditService;
use App\Services\General\MetricService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function create(): View
    {
        return view('admin.teachers.create');
    }

    public function store(
        TeacherStoreRequest $request,
        AdminAuditService $audit,
        MetricService $metrics,
    ): RedirectResponse {
        $teacher = User::query()->create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'role' => UserRole::Teacher,
            'status' => UserStatus::Active,
        ]);

        $metrics->increment('registrations');
        $audit->record($request, 'teacher.created', $teacher, null, $teacher->toArray());

        return redirect()->route('admin.users.index', ['tab' => 'teachers'])
            ->with('status', 'أُنشئ حساب المعلم. يمكنه تسجيل الدخول بالبريد وكلمة المرور التي حددتها.');
    }
}
