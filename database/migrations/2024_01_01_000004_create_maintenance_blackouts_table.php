<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_blackouts', function (Blueprint $table) {
            $table->id();
            // NULL item_id = the blackout applies to every facility and equipment item (e.g. school-wide inventory week).
            $table->foreignId('item_id')->nullable()->constrained('facilities_equipment')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_blackouts');
    }
};
