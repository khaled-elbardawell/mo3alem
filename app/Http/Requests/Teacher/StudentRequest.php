<?php

namespace App\Http\Requests\Teacher;

use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $student = $this->route('student');
        $classroom = $this->route('classroom');

        if (! $classroom instanceof Classroom || ! ($this->user()?->can('update', $classroom) ?? false)) {
            return false;
        }

        if ($student instanceof Student) {
            return $this->user()->can('update', $student)
                && $classroom->students()->whereKey($student->id)->exists();
        }

        return $this->user()->can('create', Student::class);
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
        ];
    }
}
