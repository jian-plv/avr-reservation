<?php

namespace App\Services;

use App\Models\FacilityEquipment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every state change of a reservation goes through here.
 *
 * CONCURRENCY MODEL
 * Each method runs in a DB transaction and first takes a row lock (SELECT ... FOR UPDATE) on the
 * facilities_equipment row, then on the reservation row. Always locking in that order prevents deadlocks.
 * Because the item row is the lock, two teachers submitting the same slot, or two custodians
 * pressing "Check Out" at the same moment, are serialised: the second one waits, then re-reads fresh
 * data and is rejected if the first one already consumed the slot or the stock.
 */
class ReservationService
{
    public function __construct(private readonly ReservationConflictService $conflicts)
    {
    }

    /** Faculty submits a request → status Pending. */
    public function create(User $user, array $data): Reservation
    {
        return DB::transaction(function () use ($user, $data) {
            $item = FacilityEquipment::lockForUpdate()->findOrFail($data['item_id']);

            $quantity = $item->isRoom() ? 1 : max(1, (int) ($data['quantity'] ?? 1));

            // Hard validation: re-run the conflict check while holding the lock.
            $this->assertSlotFree($item, $data['res_date'], $data['start_time'], $data['end_time'], $quantity, null, 'slot');

            return Reservation::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'section_name' => $data['section_name'],
                'quantity' => $quantity,
                'res_date' => $data['res_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'purpose' => $data['purpose'],
                'status' => Reservation::STATUS_PENDING,
            ]);
        });
    }

    public function approve(Reservation $reservation, User $by): Reservation
    {
        return DB::transaction(function () use ($reservation, $by) {
            [$item, $r] = $this->lock($reservation);
            $this->assertStatus($r, Reservation::STATUS_PENDING, 'approved');

            if ($r->res_date->lt(today())) {
                $this->fail('This reservation date has already passed and can no longer be approved.');
            }

            // Re-check (ignoring itself): a blackout or maintenance status may have been added since it was filed.
            $this->assertSlotFree(
                $item, $r->res_date->toDateString(), $r->start_time, $r->end_time, $r->quantity, $r->id, 'workflow',
            );

            $r->update(['status' => Reservation::STATUS_APPROVED, 'reviewed_by' => $by->id]);

            return $r;
        });
    }

    public function reject(Reservation $reservation, User $by, ?string $reason = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $by, $reason) {
            [, $r] = $this->lock($reservation);
            $this->assertStatus($r, Reservation::STATUS_PENDING, 'rejected');

            $r->update([
                'status' => Reservation::STATUS_REJECTED,
                'reviewed_by' => $by->id,
                'rejection_reason' => $reason,
            ]);

            return $r;
        });
    }

    public function cancel(Reservation $reservation): Reservation
    {
        return DB::transaction(function () use ($reservation) {
            [, $r] = $this->lock($reservation);
            $this->assertStatus($r, Reservation::STATUS_PENDING, 'cancelled');

            $r->update(['status' => Reservation::STATUS_CANCELLED]);

            return $r;
        });
    }

    /** Physical release of the room key / equipment → available_qty goes DOWN. */
    public function checkOut(Reservation $reservation, User $by): Reservation
    {
        return DB::transaction(function () use ($reservation, $by) {
            [$item, $r] = $this->lock($reservation);
            $this->assertStatus($r, Reservation::STATUS_APPROVED, 'checked out');

            if (! $r->res_date->isToday()) {
                $this->fail('Items can only be checked out on the reserved date.');
            }
            if (! $item->isBookable()) {
                $this->fail("{$item->item_name} is under {$item->status} status and cannot be released.");
            }
            // Guard against going negative: previous loans may not be back yet.
            if ($item->available_qty < $r->quantity) {
                $this->fail("Only {$item->available_qty} unit(s) of {$item->item_name} are in stock; {$r->quantity} requested.");
            }

            $item->decrement('available_qty', $r->quantity);

            $r->update([
                'status' => Reservation::STATUS_CHECKED_OUT,
                'checked_out_by' => $by->id,
                'checked_out_at' => now(),
            ]);

            return $r;
        });
    }

    /** Physical return → available_qty goes back UP, with optional condition notes. */
    public function returnItem(Reservation $reservation, User $by, ?string $conditionNotes = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $by, $conditionNotes) {
            [$item, $r] = $this->lock($reservation);
            $this->assertStatus($r, Reservation::STATUS_CHECKED_OUT, 'returned');

            // Never exceed total_qty even if the catalog was edited while the item was out.
            $item->update(['available_qty' => min($item->total_qty, $item->available_qty + $r->quantity)]);

            $r->update([
                'status' => Reservation::STATUS_RETURNED,
                'returned_by' => $by->id,
                'returned_at' => now(),
                'condition_notes' => $conditionNotes ?: null,
            ]);

            return $r;
        });
    }

    /** Lock item first, then reservation (fixed order → no deadlocks). Returns fresh copies. */
    private function lock(Reservation $reservation): array
    {
        $item = FacilityEquipment::lockForUpdate()->findOrFail($reservation->item_id);
        $fresh = Reservation::lockForUpdate()->findOrFail($reservation->id);

        return [$item, $fresh];
    }

    private function assertStatus(Reservation $r, string $expected, string $action): void
    {
        if ($r->status !== $expected) {
            $this->fail('This reservation is '.str_replace('_', ' ', $r->status)." and cannot be {$action}.");
        }
    }

    private function assertSlotFree(
        FacilityEquipment $item, string $date, string $start, string $end, int $qty, ?int $ignoreId, string $errorKey,
    ): void {
        $result = $this->conflicts->check($item, $date, $start, $end, $qty, $ignoreId);

        if (! $result['available']) {
            throw ValidationException::withMessages([$errorKey => $result['messages']]);
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['workflow' => $message]);
    }
}
