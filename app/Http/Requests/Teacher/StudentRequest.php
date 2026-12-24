<?php

namespace App\Http\Requests\Teacher;

use App\Models\Student;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $student = $this->route('student');

        return $this->user()?->can($student instanceof Student ? 'update' : 'create', $student ?? Student::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'classroom_id' => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('classrooms', 'id')->where(fn (Builder $query): Builder => $query
                    ->where('teacher_id', $this->user()->id)->whereNull('deleted_at')),
            ],
        ];
    }
}
