<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add Bell (internet/phone) as a recurring monthly utility.
     * Uses insert rather than model to avoid class dependencies.
     */
    public function up()
    {
        $exists = DB::table('MoorePark_Utilities')
            ->where('name', 'Bell')
            ->exists();

        if (! $exists) {
            DB::table('MoorePark_Utilities')->insert([
                'name' => 'Bell',
                'amount' => 0.00,
                'is_variable_amount' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        DB::table('MoorePark_Utilities')
            ->where('name', 'Bell')
            ->delete();
    }
};
