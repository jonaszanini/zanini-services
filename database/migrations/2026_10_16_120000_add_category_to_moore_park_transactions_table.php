<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional expense category. Null is the safe default for existing rows.
     * No foreign key, so this cannot cascade-delete ledger data.
     */
    public function up()
    {
        Schema::table('MoorePark_Transactions', function (Blueprint $table) {
            $table->string('category', 40)->nullable();
        });
    }

    public function down()
    {
        Schema::table('MoorePark_Transactions', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
