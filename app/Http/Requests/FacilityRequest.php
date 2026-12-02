<?php

namespace App\Http\Requests;

use App\Models\FacilityEquipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'item_name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(FacilityEquipment::CATEGORIES)],
            'total_qty' => ['required', 'integer', 'min:1', 'max:1000'],
            'status' => ['required', Rule::in(FacilityEquipment::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'item_name.required' => 'Please enter the item or room name.',
            'category.in' => 'Please choose a valid category.',
            'total_qty.min' => 'Total quantity must be at least 1.',
            'status.in' => 'Please choose a valid status.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // A room is a single bookable unit.
        if ($this->input('category') === FacilityEquipment::CATEGORY_ROOM) {
            $this->merge(['total_qty' => 1]);
        }
    }
}
