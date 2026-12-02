<?php

namespace Tests\Feature;

use App\Models\FacilityEquipment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_export_utilization_with_booked_hours(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = FacilityEquipment::create([
            'item_name' => 'Report test microscope',
            'category' => FacilityEquipment::CATEGORY_SCIENCE,
            'total_qty' => 5,
            'available_qty' => 5,
            'status' => FacilityEquipment::STATUS_AVAILABLE,
        ]);
        $date = today()->toDateString();

        Reservation::create([
            'user_id' => $admin->id,
            'item_id' => $item->id,
            'section_name' => 'Grade 10-A',
            'quantity' => 2,
            'res_date' => $date,
            'start_time' => '09:00:00',
            'end_time' => '10:30:00',
            'purpose' => 'Report query coverage',
            'status' => Reservation::STATUS_APPROVED,
        ]);

        $this->actingAs($admin)
            ->get(route('reports.index', ['from' => $date, 'to' => $date]))
            ->assertOk()
            ->assertSee('Report test microscope')
            ->assertSee('1.5');

        $export = $this->actingAs($admin)
            ->get(route('reports.export', ['from' => $date, 'to' => $date]));

        $export->assertOk();
        $this->assertStringContainsString('1.5', $export->streamedContent());
    }
}
