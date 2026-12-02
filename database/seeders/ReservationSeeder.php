<?php

namespace Database\Seeders;

use App\Models\FacilityEquipment;
use App\Models\MaintenanceBlackout;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReservationSeeder extends Seeder
{
    /** A few non-overlapping sample bookings relative to today, so every screen has something to show. */
    public function run(): void
    {
        $maria = User::where('email', 'faculty1@school.test')->first();
        $jose = User::where('email', 'faculty2@school.test')->first();
        $lab = User::where('email', 'lab@school.test')->first();
        $admin = User::where('email', 'admin@school.test')->first();
        $item = fn (string $name) => FacilityEquipment::where('item_name', $name)->first();

        $rows = [
            [$maria, 'Computer Laboratory', 'Grade 10 – Newton', 1, today(), '08:00', '09:00', 'Spreadsheet lesson', 'Approved'],
            [$jose, 'Computer Laboratory', 'Grade 11 TVL-ICT A', 1, today(), '09:00', '11:00', 'Web design activity', 'Pending'],
            [$maria, 'Compound Microscope', 'Grade 8 – Curie', 6, today(), '10:00', '11:00', 'Cell structure observation', 'Approved'],
            [$jose, 'LCD Projector', 'Student Council', 1, today()->addDay(), '13:00', '15:00', 'General assembly', 'Pending'],
            [$maria, 'Audio-Visual Room (AVR)', 'Grade 9 – Darwin', 1, today()->addDays(2), '10:00', '12:00', 'Documentary viewing: ecosystems', 'Approved'],
            [$jose, 'Science Laboratory 1', 'Grade 9 – Darwin', 1, today()->subDays(3), '13:00', '15:00', 'Titration activity', 'Returned'],
        ];

        foreach ($rows as [$user, $name, $section, $qty, $date, $start, $end, $purpose, $status]) {
            Reservation::create([
                'user_id' => $user->id, 'item_id' => $item($name)->id, 'section_name' => $section, 'quantity' => $qty,
                'res_date' => $date->toDateString(), 'start_time' => $start, 'end_time' => $end, 'purpose' => $purpose,
                'status' => $status,
                'reviewed_by' => $status === 'Pending' ? null : $lab->id,
            ]);
        }

        MaintenanceBlackout::create([
            'item_id' => $item('Science Laboratory 2')->id,
            'start_date' => today()->addDays(10)->toDateString(),
            'end_date' => today()->addDays(12)->toDateString(),
            'reason' => 'Ventilation repair',
            'created_by' => $admin->id,
        ]);
    }
}
