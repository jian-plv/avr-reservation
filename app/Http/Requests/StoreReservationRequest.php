<?php

namespace App\Http\Requests;

class StoreReservationRequest extends CheckSlotRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'section_name' => ['required', 'string', 'max:100'],
            'purpose' => ['required', 'string', 'min:5', 'max:500'],
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'section_name.required' => 'Please enter the class section or club name (e.g. "Grade 9 – Newton").',
            'purpose.required' => 'Please describe what the reservation is for.',
            'purpose.min' => 'Please give a little more detail about the purpose.',
        ]);
    }
}
