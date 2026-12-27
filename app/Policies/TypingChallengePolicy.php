<?php

namespace App\Policies;

use App\Models\TypingChallenge;
use App\Models\User;

class TypingChallengePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isTeacher() && $user->isActive();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->hasVerifiedEmail();
    }

    public function view(User $user, TypingChallenge $typingChallenge): bool
    {
        return $this->viewAny($user) && $typingChallenge->teacher_id === $user->id;
    }

    public function update(User $user, TypingChallenge $typingChallenge): bool
    {
        return $this->view($user, $typingChallenge) && $this->create($user);
    }
}
