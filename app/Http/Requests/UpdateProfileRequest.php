<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'mascot' => ['sometimes', 'nullable', 'string', 'max:50'],
            'target_band' => ['sometimes', 'required', 'numeric', 'between:0,9'],
            'daily_minutes' => ['sometimes', 'required', 'integer', 'between:1,120'],
        ];
    }
}
