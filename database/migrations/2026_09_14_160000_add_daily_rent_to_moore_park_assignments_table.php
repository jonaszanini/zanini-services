<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('MoorePark_Assignments', function (Blueprint $table) {
            $table->decimal('daily_rent', 10, 2)->nullable()->after('period_rent');
        });
    }

    public function down()
    {
        Schema::table('MoorePark_Assignments', function (Blueprint $table) {
            $table->dropColumn('daily_rent');
        });
    }
};
