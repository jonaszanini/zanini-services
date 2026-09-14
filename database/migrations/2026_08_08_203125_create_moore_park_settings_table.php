<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Single-row settings table (the app always reads/writes id=1).
     */
    public function up()
    {
        Schema::create('MoorePark_Settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('landlord_split_percentage', 5, 2)->default(55.00);
            $table->decimal('manager_split_percentage', 5, 2)->default(45.00);
            $table->timestamps();
        });

        DB::table('MoorePark_Settings')->insert([
            'landlord_split_percentage' => 55.00,
            'manager_split_percentage' => 45.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('MoorePark_Settings');
    }
};
