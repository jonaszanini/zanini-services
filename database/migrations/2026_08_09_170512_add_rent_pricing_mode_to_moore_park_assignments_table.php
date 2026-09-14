<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('MoorePark_Assignments', function (Blueprint $table) {
            // monthly = charge monthly_rent (prorated) each month
            // whole_period = charge period_rent once for the entire stay
            $table->string('rent_pricing_mode', 20)->default('monthly')->after('monthly_rent');
            $table->decimal('period_rent', 10, 2)->nullable()->after('rent_pricing_mode');
        });
    }

    public function down()
    {
        Schema::table('MoorePark_Assignments', function (Blueprint $table) {
            $table->dropColumn(['rent_pricing_mode', 'period_rent']);
        });
    }
};
