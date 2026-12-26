<?php

namespace App\Http\Requests;

use App\Models\SavedWheel;
use App\Services\WheelNameNormalizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSavedWheelRequest extends FormRequest
{
    /**
     * Remove blank imported rows before validating individual names.
     */
    protected function prepareForValidation(): void
    {
        $names = $this->input('names');

        if (! is_array($names)) {
            return;
        }

        $this->merge(['names' => WheelNameNormalizer::normalize($names)]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', SavedWheel::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'names' => ['present', 'array', 'max:'.config('resource_limits.names_per_saved_wheel', 2000)],
            'names.*' => ['required', 'string', 'max:120'],
        ];
    }
}
