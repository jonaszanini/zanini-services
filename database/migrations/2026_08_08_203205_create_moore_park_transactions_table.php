<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unified ledger: rent income, utility/supply expenses, guest refunds,
     * and partner profit distributions all live in one table so the
     * Financial Ledger screen can show a single feed.
     */
    public function up()
    {
        Schema::create('MoorePark_Transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('pending');

            // The 1st-of-month this transaction belongs to (for grouping),
            // independent of when it was actually paid.
            $table->date('month');
            $table->date('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->string('payment_method', 20)->nullable();
            $table->foreignId('etransfer_email_id')->nullable()
                ->constrained('MoorePark_EtransferEmails')->nullOnDelete();

            // Who fronted the cash (supply expenses) - reimbursed first at
            // month-end, before the remaining balance is split by percentage.
            $table->string('paid_by', 20)->nullable();

            // Which partner a distribution-type row belongs to.
            $table->string('partner', 20)->nullable();

            $table->foreignId('assignment_id')->nullable()
                ->constrained('MoorePark_Assignments')->cascadeOnDelete();
            $table->foreignId('utility_id')->nullable()
                ->constrained('MoorePark_Utilities')->nullOnDelete();
            $table->foreignId('guest_id')->nullable()
                ->constrained('MoorePark_Guests')->nullOnDelete();

            $table->string('description', 255)->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['month', 'type']);
            $table->index(['type', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('MoorePark_Transactions');
    }
};
