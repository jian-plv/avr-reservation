<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validates the date/time/item inputs. Shared by the live AJAX check (GET) and the booking form (POST).
 */
class CheckSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Routes are already behind auth + role middleware.
    }

    public function rules(): array
    {
        $open = config('reservation.open_time');
        $close = config('reservation.close_time');
        $latest = now()->addDays((int) config('reservation.max_advance_days'))->toDateString();

        return [
            'item_id' => ['required', 'integer', 'exists:facilities_equipment,id'],
            'res_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.$latest],
            'start_time' => ['required', 'date_format:H:i', 'after_or_equal:'.$open, 'before:'.$close],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time', 'before_or_equal:'.$close],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    public function messages(): array
    {
        $open = Carbon::createFromFormat('H:i', config('reservation.open_time'))->format('g:i A');
        $close = Carbon::createFromFormat('H:i', config('reservation.close_time'))->format('g:i A');

        return [
            'item_id.required' => 'Please choose a room or equipment item.',
            'item_id.exists' => 'The selected item does not exist.',
            'res_date.required' => 'Please pick a reservation date.',
            'res_date.after_or_equal' => 'The reservation date cannot be in the past.',
            'res_date.before_or_equal' => 'Reservations can only be made up to '.config('reservation.max_advance_days').' days ahead.',
            'start_time.required' => 'Please enter a start time.',
            'start_time.after_or_equal' => "Reservations start no earlier than {$open}.",
            'start_time.before' => "Reservations must start before {$close}.",
            'end_time.required' => 'Please enter an end time.',
            'end_time.after' => 'The end time must be later than the start time.',
            'end_time.before_or_equal' => "Reservations must end by {$close}.",
            'quantity.min' => 'Quantity must be at least 1.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            // A booking for today must start in the future (compared in the app timezone).
            if ($this->input('res_date') === now()->toDateString() && $this->input('start_time') < now()->format('H:i')) {
                $v->errors()->add('start_time', 'That start time has already passed today.');
            }
        });
    }
}
