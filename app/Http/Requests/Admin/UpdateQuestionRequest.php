<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lesson_id' => ['sometimes', 'required', 'integer', 'exists:lessons,id'],
            'passage' => ['sometimes', 'nullable', 'string'],
            'audio_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'prompt' => ['sometimes', 'required', 'string'],
            'options' => ['sometimes', 'required', 'array', 'min:2'],
            'options.*.text' => ['required', 'string', 'max:500'],
            'options.*.is_correct' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->has('options') || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $hasCorrect = collect($this->input('options', []))
                    ->contains(fn ($option): bool => filter_var($option['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN));

                if (! $hasCorrect) {
                    $validator->errors()->add('options', 'At least one option must be marked as correct.');
                }
            },
        ];
    }
}
