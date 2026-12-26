<?php

namespace App\Http\Requests;

use App\Models\Classroom;
use App\Models\Competition;
use App\Models\SavedWheel;
use App\Services\WheelNameNormalizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCompetitionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('names'))) {
            $this->merge(['names' => WheelNameNormalizer::normalize($this->input('names'))]);
        }
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Competition::class) ?? false;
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
            'saved_wheel_id' => [
                'nullable',
                'integer',
                Rule::exists((new SavedWheel)->getTable(), 'id')->where(
                    fn (Builder $query): Builder => $query
                        ->where('user_id', $this->user()->id)
                        ->whereNull('deleted_at'),
                ),
            ],
            'new_list_title' => [
                'nullable',
                'string',
                'max:120',
            ],
            'classroom_id' => [
                'nullable',
                'integer',
                Rule::exists((new Classroom)->getTable(), 'id')->where(
                    fn (Builder $query): Builder => $query
                        ->where('teacher_id', $this->user()->id)
                        ->whereNull('deleted_at'),
                ),
            ],
            'names' => ['nullable', 'array', 'max:2000'],
            'names.*' => ['required', 'string', 'max:120'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $sources = (int) $this->filled('saved_wheel_id')
                    + (int) $this->filled('new_list_title')
                    + (int) $this->filled('classroom_id')
                    + (int) $this->has('names');

                if ($this->filled('saved_wheel_id') && $this->filled('new_list_title')) {
                    $validator->errors()->add('saved_wheel_id', 'اختر مصدرًا واحدًا للمشاركين.');
                } elseif ($sources !== 1) {
                    $validator->errors()->add('names', 'اختر مصدرًا واحدًا للمشاركين.');
                }
            },
        ];
    }
}
