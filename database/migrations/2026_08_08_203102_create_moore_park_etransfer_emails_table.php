<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('MoorePark_EtransferEmails', function (Blueprint $table) {
            $table->id();
            $table->string('label', 120);
            $table->string('email', 190);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('MoorePark_EtransferEmails');
    }
};
