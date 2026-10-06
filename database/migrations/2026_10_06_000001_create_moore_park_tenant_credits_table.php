<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Auditable per-tenant credit ledger. Credits are funds held on behalf of
     * a tenant (e.g. deposits, overpayments, advance payments). Each entry
     * records money in or out with a reason and optional link to the related
     * rent transaction.
     */
    public function up()
    {
        Schema::create('MoorePark_TenantCredits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')
                ->constrained('MoorePark_Guests')
                ->cascadeOnDelete();

            // Positive = credit added (deposit, overpayment)
            // Negative = credit applied (used toward rent)
            $table->decimal('amount', 10, 2);

            // Reason for the credit entry
            $table->string('type', 30);

            $table->string('description', 255)->nullable();
            $table->text('notes')->nullable();

            // The rent transaction this credit was applied to (for applications)
            $table->foreignId('applied_to_transaction_id')->nullable()
                ->constrained('MoorePark_Transactions')
                ->nullOnDelete();

            // The rent transaction that generated the overpayment (for overpayments)
            $table->foreignId('source_transaction_id')->nullable()
                ->constrained('MoorePark_Transactions')
                ->nullOnDelete();

            // The month this credit is associated with (for reporting)
            $table->date('month')->nullable();

            // Date the credit was recorded
            $table->timestamp('recorded_at');

            $table->timestamps();

            $table->index('guest_id');
            $table->index(['guest_id', 'type']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('MoorePark_TenantCredits');
    }
};
