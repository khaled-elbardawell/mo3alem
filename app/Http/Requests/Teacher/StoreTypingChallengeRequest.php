<?php

namespace App\Http\Requests\Teacher;

use App\Models\TypingChallenge;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTypingChallengeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', TypingChallenge::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'], 'classroom_id' => ['required', 'integer'],
            'access_mode' => ['required', Rule::in(['name', 'password'])], 'language' => ['required', Rule::in(['ar', 'en'])],
            'opens_at' => ['nullable', 'date'], 'closes_at' => ['nullable', 'date', 'after:now', Rule::when($this->filled('opens_at'), 'after:opens_at')],
        ];
    }
}
