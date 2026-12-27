<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class TypingChallengeActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('typingChallenge')) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
