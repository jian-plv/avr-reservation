<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckSlotRequest;
use App\Models\FacilityEquipment;
use App\Services\ReservationConflictService;
use Illuminate\Http\JsonResponse;

/**
 * Live availability check called by the Alpine.js booking form (soft validation).
 * The authoritative check runs again inside ReservationService::create().
 */
class SlotCheckController extends Controller
{
    public function __invoke(CheckSlotRequest $request, ReservationConflictService $conflicts): JsonResponse
    {
        $data = $request->validated();
        $item = FacilityEquipment::findOrFail($data['item_id']);
        $quantity = $item->isRoom() ? 1 : max(1, (int) ($data['quantity'] ?? 1));

        $result = $conflicts->check($item, $data['res_date'], $data['start_time'], $data['end_time'], $quantity);

        return response()->json([
            'available' => $result['available'],
            'messages' => $result['messages'],
            'remaining_qty' => $result['remaining_qty'],
            'total_qty' => $item->total_qty,
            'conflicts' => $result['conflicts']->map(fn ($r) => [
                'time' => $r->time_range,
                'section' => $r->section_name,
                'teacher' => $r->user->name ?? '',
                'status' => str_replace('_', ' ', $r->status),
                'quantity' => $r->quantity,
            ])->values(),
        ]);
    }
}
