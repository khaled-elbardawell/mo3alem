<?php

namespace App\Actions\General\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $attributes = ['password' => Hash::make($input['password'])];

        if (! $user->hasVerifiedEmail() && $user->externalUserLinks()->exists()) {
            $attributes['email_verified_at'] = now();
        }

        $user->forceFill($attributes)->save();
    }
}
