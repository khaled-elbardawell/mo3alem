<?php

namespace App\Http\Responses\General;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response for a successful login.
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return response()->json([
                'two_factor' => false,
                'password_change_required' => (bool) $request->user()?->must_change_password,
            ]);
        }

        if ($request->user()?->must_change_password) {
            return redirect()->route('profile.edit')->with(
                'status',
                'يجب تغيير كلمة المرور المؤقتة قبل استخدام الحساب.',
            );
        }

        $destination = match (true) {
            $request->user()?->isAdmin() => route('admin.dashboard'),
            $request->user()?->isTeacher() => route('dashboard'),
            default => route('home'),
        };

        return redirect()->intended($destination);
    }
}
