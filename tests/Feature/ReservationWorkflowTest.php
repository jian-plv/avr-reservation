<?php

namespace Tests\Feature;

use App\Models\FacilityEquipment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReservationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite(); // no built assets needed when rendering views in tests
    }

    private function item(array $overrides = []): FacilityEquipment
    {
        return FacilityEquipment::create(array_merge([
            'item_name' => 'LCD Projector', 'category' => 'ICT_Gear',
            'total_qty' => 2, 'available_qty' => 2, 'status' => 'Available',
        ], $overrides));
    }

    private function user(string $role = 'faculty'): User
    {
        return User::create(['name' => 'Test '.$role, 'email' => uniqid().'@school.test', 'password' => 'password', 'role' => $role]);
    }

    private function book(User $u, FacilityEquipment $i, string $date, string $start, string $end, int $qty = 1): Reservation
    {
        return app(ReservationService::class)->create($u, [
            'item_id' => $i->id, 'section_name' => 'Grade 9', 'res_date' => $date,
            'start_time' => $start, 'end_time' => $end, 'purpose' => 'Class activity', 'quantity' => $qty,
        ]);
    }

    public function test_overlapping_room_booking_is_blocked_but_back_to_back_is_allowed(): void
    {
        $room = $this->item(['item_name' => 'AVR', 'category' => 'Room', 'total_qty' => 1, 'available_qty' => 1]);
        $teacher = $this->user();
        $date = now()->addDay()->toDateString();

        $this->book($teacher, $room, $date, '08:00', '09:00');

        // Partial overlap and containment are both conflicts.
        foreach ([['08:30', '09:30'], ['07:00', '10:00']] as [$s, $e]) {
            try {
                $this->book($teacher, $room, $date, $s, $e);
                $this->fail("Expected a conflict for {$s}-{$e}");
            } catch (ValidationException $ex) {
                $this->assertArrayHasKey('slot', $ex->errors());
            }
        }

        // Starting exactly when the previous booking ends is fine.
        $this->assertSame('Pending', $this->book($teacher, $room, $date, '09:00', '10:00')->status);
    }

    public function test_equipment_can_be_shared_until_stock_runs_out(): void
    {
        $projector = $this->item(['total_qty' => 2, 'available_qty' => 2]);
        $teacher = $this->user();
        $date = now()->addDay()->toDateString();

        $this->book($teacher, $projector, $date, '08:00', '10:00');
        $this->book($teacher, $projector, $date, '09:00', '11:00');

        $this->expectException(ValidationException::class);
        $this->book($teacher, $projector, $date, '09:30', '10:30'); // third unit does not exist
    }

    public function test_checkout_and_return_move_available_qty(): void
    {
        $projector = $this->item(['total_qty' => 3, 'available_qty' => 3]);
        $teacher = $this->user();
        $lab = $this->user('lab_incharge');
        $service = app(ReservationService::class);

        $reservation = $this->book($teacher, $projector, now()->toDateString(), '08:00', '09:00', 2);
        $service->approve($reservation, $lab);

        $service->checkOut($reservation, $lab);
        $this->assertSame(1, $projector->fresh()->available_qty);

        $service->returnItem($reservation, $lab, 'Lens cap missing');
        $this->assertSame(3, $projector->fresh()->available_qty);
        $this->assertSame('Lens cap missing', $reservation->fresh()->condition_notes);
    }

    public function test_cannot_check_out_twice(): void
    {
        $projector = $this->item(['total_qty' => 1, 'available_qty' => 1]);
        $lab = $this->user('lab_incharge');
        $service = app(ReservationService::class);

        $reservation = $this->book($this->user(), $projector, now()->toDateString(), '08:00', '09:00');
        $service->approve($reservation, $lab);
        $service->checkOut($reservation, $lab);

        $this->expectException(ValidationException::class);
        $service->checkOut($reservation, $lab);
    }

    public function test_faculty_cannot_open_the_approval_queue(): void
    {
        $this->actingAs($this->user())->get('/approvals')->assertForbidden();
        $this->actingAs($this->user('lab_incharge'))->get('/approvals')->assertOk();
    }

    public function test_live_check_endpoint_reports_a_conflict_as_json(): void
    {
        $room = $this->item(['item_name' => 'ICT Lab', 'category' => 'Room', 'total_qty' => 1, 'available_qty' => 1]);
        $teacher = $this->user();
        $date = now()->addDay()->toDateString();
        $this->book($teacher, $room, $date, '08:00', '09:00');

        $this->actingAs($teacher)
            ->getJson('/api/reservations/check-slot?'.http_build_query([
                'item_id' => $room->id, 'res_date' => $date, 'start_time' => '08:30', 'end_time' => '09:30',
            ]))
            ->assertOk()
            ->assertJsonPath('available', false)
            ->assertJsonCount(1, 'conflicts');
    }
}
