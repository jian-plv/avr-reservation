<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities_equipment', function (Blueprint $table) {
            $table->id();
            $table->string('item_name');
            $table->enum('category', ['Room', 'Science_Apparatus', 'ICT_Gear']);
            $table->unsignedInteger('total_qty')->default(1);
            // Units physically on the shelf right now (total_qty minus units that are checked out).
            $table->unsignedInteger('available_qty')->default(1);
            $table->enum('status', ['Available', 'Maintenance', 'Retired'])->default('Available');
            $table->timestamps();

            $table->index(['category', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facilities_equipment');
    }
};
