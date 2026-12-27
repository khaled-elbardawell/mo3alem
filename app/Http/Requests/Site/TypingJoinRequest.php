<?php

namespace App\Http\Requests\Site;

use Illuminate\Foundation\Http\FormRequest;

class TypingJoinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('password')) {
            $this->merge(['password' => strtoupper(trim((string) $this->input('password')))]);
        }
    }

    public function rules(): array
    {
        return ['participant_id' => ['required', 'integer'], 'password' => ['nullable', 'string', 'max:20']];
    }
}
