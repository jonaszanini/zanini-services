<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('MoorePark_Guests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 190);
            $table->string('email', 190)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('photo_id_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('name');
        });
    }

    public function down()
    {
        Schema::dropIfExists('MoorePark_Guests');
    }
};
