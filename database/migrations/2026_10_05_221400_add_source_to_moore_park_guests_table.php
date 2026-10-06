<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('MoorePark_Guests', function (Blueprint $table) {
            $table->string('source', 20)->default('direct')->after('name');
        });
    }

    public function down()
    {
        Schema::table('MoorePark_Guests', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
