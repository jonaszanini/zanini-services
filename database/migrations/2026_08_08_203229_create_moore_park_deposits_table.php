<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Liability ledger for last-month-rent deposits. A deposit is "held"
     * (not counted as profit) until it is "applied" against the guest's
     * final month's rent transaction, or "refunded" if they leave early.
     */
    public function up()
    {
        Schema::create('MoorePark_Deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('MoorePark_Assignments')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('held');
            $table->foreignId('applied_transaction_id')->nullable()
                ->constrained('MoorePark_Transactions')->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('MoorePark_Deposits');
    }
};
