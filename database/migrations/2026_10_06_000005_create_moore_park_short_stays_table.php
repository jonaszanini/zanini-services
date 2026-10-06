<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Short-term stays (e.g. Airbnb bookings) that don't create a monthly
     * tenant. Their payouts count as income in the month received.
     */
    public function up()
    {
        Schema::create('MoorePark_ShortStays', function (Blueprint $table) {
            $table->id();

            $table->string('guest_name', 190);
            $table->foreignId('room_id')
                ->constrained('MoorePark_Rooms')
                ->cascadeOnDelete();

            $table->date('check_in');
            $table->date('check_out');

            // Amount: either total or per-night (see is_nightly_rate)
            $table->decimal('amount', 10, 2);
            $table->boolean('is_nightly_rate')->default(false);

            $table->string('platform', 50)->default('airbnb');
            $table->date('payout_date')->nullable();
            $table->boolean('is_paid')->default(false);

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['check_in', 'check_out']);
            $table->index('payout_date');
            $table->index('is_paid');
        });
    }

    public function down()
    {
        Schema::dropIfExists('MoorePark_ShortStays');
    }
};
