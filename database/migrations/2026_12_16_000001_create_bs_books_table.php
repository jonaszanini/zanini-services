<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bs_books', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('series');
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('bible_reference');
            $table->string('interior_type', 32)->default('standard_color');
            $table->string('trim_size', 32)->default('8.5x8.5');
            $table->string('bleed_size', 32)->default('8.75x8.75');
            $table->unsignedInteger('total_pages')->default(32);
            $table->decimal('print_cost_usd', 6, 2)->default(4.00);
            $table->string('status', 32)->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bs_books');
    }
};
