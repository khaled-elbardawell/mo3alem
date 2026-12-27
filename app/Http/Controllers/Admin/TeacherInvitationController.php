<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\General\Controller;
use App\Models\User;
use App\Services\Admin\AdminAuditService;
use App\Services\General\TeacherInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeacherInvitationController extends Controller
{
    public function __invoke(Request $request, User $user, TeacherInvitationService $invitations, AdminAuditService $audit): RedirectResponse
    {
        abort_unless($user->isTeacher() && $user->isActive() && ! $user->trashed(), 404);

        $invitations->send($user);
        $audit->record($request, 'teacher.invited', $user);

        return back()->with('status', 'أُعيد إرسال دعوة المعلم.');
    }
}
