<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('MoorePark_Rooms', function (Blueprint $table) {
            $table->id();
            $table->string('floor', 20);
            $table->string('name', 120);
            $table->boolean('has_ensuite')->default(false);
            $table->decimal('rent_amount', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('floor');
            $table->index('is_active');
        });
    }

    public function down()
    {
        Schema::dropIfExists('MoorePark_Rooms');
    }
};
