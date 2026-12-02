<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BlackoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'item_id' => ['nullable', 'integer', 'exists:facilities_equipment,id'],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'The blackout cannot start in the past.',
            'end_date.after_or_equal' => 'The end date must be on or after the start date.',
            'reason.required' => 'Please give a reason (e.g. "Aircon repair").',
        ];
    }
}
