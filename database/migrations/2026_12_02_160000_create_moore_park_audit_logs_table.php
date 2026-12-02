<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('MoorePark_AuditLogs', function (Blueprint $table) {
            $table->id();
            $table->string('actor', 190);
            $table->string('action', 80);
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->unsignedBigInteger('assignment_id')->nullable();
            $table->date('month')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->decimal('old_amount', 10, 2)->nullable();
            $table->decimal('new_amount', 10, 2)->nullable();
            $table->string('reason', 1000)->nullable();
            $table->text('details')->nullable();
            $table->timestamps();

            $table->index(['action', 'created_at']);
            $table->index('assignment_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('MoorePark_AuditLogs');
    }
};
