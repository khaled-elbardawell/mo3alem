<?php

namespace App\Http\Requests\Site;

use Illuminate\Foundation\Http\FormRequest;

class TypingAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['characters' => ['required', 'string', 'max:100000']];
    }
}
