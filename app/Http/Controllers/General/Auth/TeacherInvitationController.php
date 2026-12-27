<?php

namespace App\Http\Controllers\General\Auth;

use App\Enums\General\UserRole;
use App\Enums\General\UserStatus;
use App\Http\Controllers\General\Controller;
use App\Http\Requests\General\Auth\AcceptTeacherInvitationRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeacherInvitationController extends Controller
{
    public function edit(Request $request, string $token): View
    {
        $teacher = User::query()
            ->where('email', $request->string('email')->toString())
            ->where('role', UserRole::Teacher)
            ->where('status', UserStatus::Active)
            ->firstOrFail();

        abort_unless(Password::broker()->tokenExists($teacher, $token), 404);

        return view('general.auth.teacher-invitation', ['token' => $token, 'email' => $teacher->email]);
    }

    public function update(AcceptTeacherInvitationRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $teacher = User::query()
            ->where('email', $credentials['email'])
            ->where('role', UserRole::Teacher)
            ->where('status', UserStatus::Active)
            ->first();

        if ($teacher === null) {
            return back()->withErrors(['email' => 'رابط الدعوة غير صالح أو انتهت صلاحيته.']);
        }

        $status = Password::broker()->reset($credentials, function (User $user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PasswordReset) {
            return back()->withErrors(['email' => 'رابط الدعوة غير صالح أو انتهت صلاحيته.']);
        }

        $requiresEmailVerification = ! $teacher->hasVerifiedEmail();

        if ($requiresEmailVerification) {
            $teacher->sendEmailVerificationNotification();
        }

        return redirect()->route('login')
            ->with('status', $requiresEmailVerification
                ? 'تم تعيين كلمة المرور. تحقق من بريدك الإلكتروني لتفعيل الحساب، ثم سجّل الدخول.'
                : 'تم تعيين كلمة المرور. يمكنك تسجيل الدخول الآن.');
    }
}
