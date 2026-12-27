<?php

namespace App\Http\Requests\Teacher;

use App\Models\SmartBoard;
use App\Rules\Teacher\ValidSmartBoardState;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSmartBoardRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $smartBoard = $this->route('smartBoard');

        return $smartBoard instanceof SmartBoard && ($this->user()?->can('update', $smartBoard) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:120'],
            'state' => ['sometimes', 'required', 'array', new ValidSmartBoardState],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }
}
