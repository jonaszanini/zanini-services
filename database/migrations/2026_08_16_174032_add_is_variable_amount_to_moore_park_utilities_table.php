<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('MoorePark_Utilities', function (Blueprint $table) {
            // When true, monthly init still creates a pending line, but amount
            // starts at 0 and must be entered manually (e.g. Hydro bills).
            $table->boolean('is_variable_amount')->default(false)->after('amount');
        });
    }

    public function down()
    {
        Schema::table('MoorePark_Utilities', function (Blueprint $table) {
            $table->dropColumn('is_variable_amount');
        });
    }
};
