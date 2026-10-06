<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add owner cost tracking to transactions.
     *
     * Owner costs are expenses to be covered by the property owner (e.g. a
     * major repair like an AC unit). They are tracked separately: shown in
     * their own list/total, excluded from the partnership expense pool in
     * the split calculation, but still reimbursed to whichever partner paid
     * the expense out of pocket (tracked as owed by owner).
     */
    public function up()
    {
        Schema::table('MoorePark_Transactions', function (Blueprint $table) {
            $table->boolean('is_owner_cost')->default(false)->after('paid_by');
            $table->decimal('owner_contribution', 10, 2)->nullable()->after('is_owner_cost');

            $table->index('is_owner_cost');
        });
    }

    public function down()
    {
        Schema::table('MoorePark_Transactions', function (Blueprint $table) {
            $table->dropIndex(['is_owner_cost']);
            $table->dropColumn(['is_owner_cost', 'owner_contribution']);
        });
    }
};
