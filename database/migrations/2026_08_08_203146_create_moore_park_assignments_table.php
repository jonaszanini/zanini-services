<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('MoorePark_Assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('MoorePark_Rooms')->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained('MoorePark_Guests')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_long_term')->default(false);
            $table->boolean('paid_last_month_upfront')->default(false);
            // Snapshot of the room's rent at the time of assignment, so later
            // rent changes on the room don't rewrite history for past leases.
            $table->decimal('monthly_rent', 10, 2);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index('status');
            $table->index(['room_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('MoorePark_Assignments');
    }
};
