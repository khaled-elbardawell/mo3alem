<?php

namespace App\Http\Requests\Admin;

use App\Services\General\MarkdownRenderer;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePrivacyPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /** @return array{content: array<int, string>} */
    public function rules(): array
    {
        return ['content' => ['bail', 'required', 'string', 'max:50000']];
    }

    /** @return array<int, Closure> */
    public function after(MarkdownRenderer $markdown): array
    {
        return [function (Validator $validator) use ($markdown): void {
            if ($validator->errors()->has('content')) {
                return;
            }

            $html = $markdown->render($this->string('content')->toString())->toHtml();
            $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if (preg_match('/[^\s\p{Cf}\p{Z}]/u', $text) !== 1) {
                $validator->errors()->add('content', 'يرجى إدخال نص واضح لسياسة الخصوصية.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'content.required' => 'يرجى إدخال محتوى سياسة الخصوصية.',
            'content.string' => 'يجب أن يكون محتوى السياسة نصًا.',
            'content.max' => 'يجب ألا يتجاوز محتوى السياسة 50000 حرف.',
        ];
    }
}
