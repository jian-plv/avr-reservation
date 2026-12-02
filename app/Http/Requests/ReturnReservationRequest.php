<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReturnReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['condition_notes' => ['nullable', 'string', 'max:500']];
    }

    public function messages(): array
    {
        return ['condition_notes.max' => 'Condition notes may not be longer than 500 characters.'];
    }
}
