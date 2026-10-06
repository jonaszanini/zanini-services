<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('MoorePark_Transactions', function (Blueprint $table) {
            $table->decimal('expected_amount', 10, 2)->nullable()->after('amount');
        });

        // Best-effort backfill: pending rows still hold the due amount in `amount`.
        // Paid rows without a prior expected snapshot fall back to amount too.
        DB::table('MoorePark_Transactions')
            ->whereNull('expected_amount')
            ->update(['expected_amount' => DB::raw('amount')]);
    }

    public function down()
    {
        Schema::table('MoorePark_Transactions', function (Blueprint $table) {
            $table->dropColumn('expected_amount');
        });
    }
};
