<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete(); // reserved_by
            $table->foreignId('item_id')->constrained('facilities_equipment')->restrictOnDelete();
            $table->string('section_name');
            // Units requested. Always 1 for rooms; lets 10 microscopes be shared by several classes.
            $table->unsignedInteger('quantity')->default(1);
            $table->date('res_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->text('purpose');
            $table->enum('status', ['Pending', 'Approved', 'Checked_Out', 'Returned', 'Cancelled', 'Rejected'])
                ->default('Pending');
            $table->text('condition_notes')->nullable();   // filled on return
            $table->string('rejection_reason')->nullable();

            // Audit trail for the physical workflow.
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_out_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();

            // Serves the conflict query: same item, same day, active status.
            $table->index(['item_id', 'res_date', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
