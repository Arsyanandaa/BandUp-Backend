<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncGuestRequest extends FormRequest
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
            'mascot' => ['sometimes', 'nullable', 'string', 'max:50'],
            'target_band' => ['sometimes', 'nullable', 'numeric', 'between:0,9'],
            'daily_minutes' => ['sometimes', 'nullable', 'integer', 'between:1,120'],
            'xp' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'streak' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'last_active_date' => ['sometimes', 'nullable', 'date'],
            'attempts' => ['sometimes', 'nullable', 'array'],
            'attempts.*.lesson_id' => ['required', 'integer', 'exists:lessons,id'],
            'attempts.*.score' => ['required', 'integer', 'min:0', 'max:100'],
            'attempts.*.duration_seconds' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'attempts.*.created_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
