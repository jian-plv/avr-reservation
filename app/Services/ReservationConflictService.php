<?php

namespace App\Services;

use App\Models\FacilityEquipment;
use App\Models\MaintenanceBlackout;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Single source of truth for "can this item be reserved for this slot?".
 *
 * Used by BOTH the live AJAX check (soft validation, for fast feedback) and the
 * ReservationService (hard validation inside a locked transaction), so the two can never disagree.
 */
class ReservationConflictService
{
    /**
     * @param  int|null  $ignoreReservationId  Exclude this reservation (used when re-checking one that already exists).
     * @return array{available: bool, messages: string[], conflicts: Collection<int, Reservation>, remaining_qty: int}
     */
    public function check(
        FacilityEquipment $item,
        string $date,
        string $start,
        string $end,
        int $quantity = 1,
        ?int $ignoreReservationId = null,
    ): array {
        // Normalise to H:i:s so comparisons against MySQL TIME columns are exact.
        $start = Carbon::parse($start)->format('H:i:s');
        $end = Carbon::parse($end)->format('H:i:s');

        $messages = [];
        $conflicts = collect();

        // 1. The item itself must be in service.
        if (! $item->isBookable()) {
            $messages[] = "{$item->item_name} is currently under {$item->status} status and cannot be reserved.";
        }

        // 2. Maintenance blackout dates (item-specific or school-wide).
        $blackout = MaintenanceBlackout::covering($item->id, $date)->first();
        if ($blackout) {
            $messages[] = sprintf(
                'Unavailable on this date: %s (%s to %s).',
                $blackout->reason,
                $blackout->start_date->format('M j'),
                $blackout->end_date->format('M j, Y'),
            );
        }

        // 3. Asking for more units than the school owns can never succeed.
        if ($quantity > $item->total_qty) {
            $messages[] = "Only {$item->total_qty} unit(s) of {$item->item_name} exist in total (you requested {$quantity}).";
        }

        // 4. Time-slot overlap, counted in units.
        //    A room has total_qty = 1, so any overlap blocks it. A pool of 15 microscopes can be shared
        //    by several classes at once as long as the SUM of overlapping quantities stays within stock.
        $overlapping = Reservation::query()
            ->active()
            ->overlapping($item->id, $date, $start, $end)
            ->when($ignoreReservationId, fn ($q, $id) => $q->where('id', '!=', $id))
            ->with('user:id,name')
            ->orderBy('start_time')
            ->get();

        $booked = (int) $overlapping->sum('quantity');
        $remaining = $item->isBookable() ? max(0, $item->total_qty - $booked) : 0;

        if ($item->isBookable() && $quantity <= $item->total_qty && $quantity > $remaining) {
            $conflicts = $overlapping;

            if ($item->total_qty === 1) {
                foreach ($overlapping as $r) {
                    $messages[] = sprintf(
                        '%s is already reserved %s by %s (%s).',
                        $item->item_name, $r->time_range, $r->user->name ?? 'another teacher', str_replace('_', ' ', $r->status),
                    );
                }
            } else {
                $messages[] = $remaining === 0
                    ? "All {$item->total_qty} units of {$item->item_name} are already reserved during this time."
                    : "Only {$remaining} of {$item->total_qty} units are free during this time (you requested {$quantity}).";
            }
        }

        // 5. Physical stock today: units from earlier loans may still be out, which the time-slot maths cannot see.
        if (
            empty($messages)
            && Carbon::parse($date)->isToday()
            && $item->available_qty < $quantity
        ) {
            $messages[] = "Only {$item->available_qty} unit(s) are on the shelf right now; the rest are checked out and not yet returned.";
            $remaining = min($remaining, $item->available_qty);
        }

        return [
            'available' => empty($messages),
            'messages' => $messages,
            'conflicts' => $conflicts,
            'remaining_qty' => $remaining,
        ];
    }
}
