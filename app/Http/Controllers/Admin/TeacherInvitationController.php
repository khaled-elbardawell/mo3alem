<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\General\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class TeacherInvitationController extends Controller
{
    public function __invoke(User $user): RedirectResponse
    {
        abort_unless($user->isTeacher() && $user->isActive() && ! $user->trashed(), 404);

        return redirect()->route('admin.users.edit', $user)
            ->with('status', 'يمكنك تعيين كلمة مرور للمعلم من صفحة تعديل الحساب.');
    }
}
