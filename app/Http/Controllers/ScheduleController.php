<?php

namespace App\Http\Controllers;

use App\Models\FacilityEquipment;
use App\Models\MaintenanceBlackout;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $items = FacilityEquipment::where('status', '!=', FacilityEquipment::STATUS_RETIRED)
            ->orderBy('category')->orderBy('item_name')->get();

        $item = $items->firstWhere('id', $request->integer('item_id'))
            ?? $items->firstWhere('category', FacilityEquipment::CATEGORY_ROOM)
            ?? $items->first();

        try {
            $weekStart = Carbon::parse($request->query('week', today()->toDateString()))->startOfWeek(); // Monday
        } catch (\Throwable) {
            $weekStart = today()->startOfWeek();
        }

        $days = collect(range(0, 5))->map(fn ($i) => $weekStart->copy()->addDays($i)); // Mon–Sat
        $openHour = (int) substr(config('reservation.open_time'), 0, 2);
        $closeHour = (int) substr(config('reservation.close_time'), 0, 2);

        $cells = [];

        if ($item) {
            $reservations = Reservation::with('user:id,name')->active()
                ->where('item_id', $item->id)
                ->whereBetween('res_date', [$days->first()->toDateString(), $days->last()->toDateString()])
                ->get();

            $blackouts = MaintenanceBlackout::where(fn ($q) => $q->whereNull('item_id')->orWhere('item_id', $item->id))
                ->whereDate('start_date', '<=', $days->last())
                ->whereDate('end_date', '>=', $days->first())
                ->get();

            foreach ($days as $day) {
                $dayBlackout = $blackouts->first(fn ($b) => $day->between($b->start_date, $b->end_date));

                for ($h = $openHour; $h < $closeHour; $h++) {
                    $slotStart = sprintf('%02d:00:00', $h);
                    $slotEnd = sprintf('%02d:00:00', $h + 1);

                    // Same strict-overlap rule as Reservation::scopeOverlapping, evaluated in memory for the whole week.
                    $inSlot = $reservations->filter(fn ($r) => $r->res_date->isSameDay($day)
                        && $r->start_time < $slotEnd && $r->end_time > $slotStart);

                    $booked = (int) $inSlot->sum('quantity');

                    $cells[$day->toDateString()][$h] = [
                        'state' => $dayBlackout ? 'blackout'
                            : ($booked === 0 ? 'open' : ($booked >= $item->total_qty ? 'full' : 'partial')),
                        'booked' => $booked,
                        'note' => $dayBlackout?->reason,
                        'entries' => $inSlot->map(fn ($r) => [
                            'label' => $r->section_name.' · '.($r->user->name ?? ''),
                            'status' => $r->status,
                            'quantity' => $r->quantity,
                        ])->values()->all(),
                    ];
                }
            }
        }

        return view('schedule.index', [
            'items' => $items,
            'item' => $item,
            'days' => $days,
            'hours' => range($openHour, $closeHour - 1),
            'cells' => $cells,
            'weekStart' => $weekStart,
        ]);
    }
}
