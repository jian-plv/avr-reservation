<?php

namespace Database\Seeders;

use App\Models\FacilityEquipment;
use Illuminate\Database\Seeder;

class FacilityEquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // Rooms (always a single bookable unit)
            ['Science Laboratory 1', 'Room', 1],
            ['Science Laboratory 2', 'Room', 1],
            ['ICT Laboratory', 'Room', 1],
            ['Computer Laboratory', 'Room', 1],
            ['Audio-Visual Room (AVR)', 'Room', 1],
            // Science apparatus
            ['Compound Microscope', 'Science_Apparatus', 15],
            ['Stereo Microscope', 'Science_Apparatus', 5],
            ['Chemistry Lab Kit', 'Science_Apparatus', 8],
            ['Physics Lab Kit', 'Science_Apparatus', 8],
            ['Dissection Kit', 'Science_Apparatus', 10],
            ['Digital Weighing Scale', 'Science_Apparatus', 4],
            // ICT gear
            ['LCD Projector', 'ICT_Gear', 4],
            ['Portable Speaker', 'ICT_Gear', 3],
            ['Wireless Microphone', 'ICT_Gear', 5],
            ['HDMI / VGA Adapter Set', 'ICT_Gear', 6],
        ];

        foreach ($items as [$name, $category, $qty]) {
            FacilityEquipment::updateOrCreate(
                ['item_name' => $name],
                ['category' => $category, 'total_qty' => $qty, 'available_qty' => $qty, 'status' => 'Available'],
            );
        }

        // One item under maintenance so the UI shows that state.
        FacilityEquipment::where('item_name', 'Stereo Microscope')->update(['status' => 'Maintenance']);
    }
}
