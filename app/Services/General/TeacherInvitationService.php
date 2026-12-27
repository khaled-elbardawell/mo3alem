<?php

namespace App\Services\General;

use App\Models\User;
use App\Notifications\General\TeacherInvitation;
use Illuminate\Support\Facades\Password;

class TeacherInvitationService
{
    public function send(User $teacher): void
    {
        $teacher->notify(new TeacherInvitation(Password::broker()->createToken($teacher)));
    }
}
