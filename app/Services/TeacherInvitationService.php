<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\TeacherInvitation;
use Illuminate\Support\Facades\Password;

class TeacherInvitationService
{
    public function send(User $teacher): void
    {
        $teacher->notify(new TeacherInvitation(Password::broker()->createToken($teacher)));
    }
}
