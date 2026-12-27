<?php

namespace App\Actions\General\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'sometimes',
                'required',
                'string',
                Rule::in([$user->email]),
            ],
        ], [
            'email.in' => 'لا يمكن تغيير البريد الإلكتروني من حسابك.',
        ])->validateWithBag('updateProfileInformation');

        $user->forceFill([
            'name' => $validated['name'],
        ])->save();
    }
}
