<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreFaqRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:10000'],
            'sort_order' => ['required', 'integer', 'between:0,10000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'question.required' => 'يرجى إدخال السؤال.',
            'question.string' => 'يجب أن يكون السؤال نصًا.',
            'question.max' => 'يجب ألا يتجاوز السؤال 255 حرفًا.',
            'answer.required' => 'يرجى إدخال الإجابة.',
            'answer.string' => 'يجب أن تكون الإجابة نصًا.',
            'answer.max' => 'يجب ألا تتجاوز الإجابة 10000 حرف.',
            'sort_order.required' => 'يرجى إدخال ترتيب الظهور.',
            'sort_order.integer' => 'يجب أن يكون ترتيب الظهور عددًا صحيحًا.',
            'sort_order.between' => 'يجب أن يكون ترتيب الظهور بين 0 و10000.',
            'is_active.required' => 'يرجى تحديد حالة ظهور السؤال.',
            'is_active.boolean' => 'حالة ظهور السؤال غير صالحة.',
        ];
    }
}
