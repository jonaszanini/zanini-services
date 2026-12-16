<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bs_book_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained('bs_books')->cascadeOnDelete();
            $table->unsignedInteger('page_number');
            $table->string('section_type', 32);
            $table->string('page_title');
            $table->text('page_text');
            $table->text('illustration_prompt');
            $table->boolean('show_page_number')->default(false);
            $table->text('image_url')->nullable();
            $table->unsignedInteger('image_width')->nullable();
            $table->unsignedInteger('image_height')->nullable();
            $table->decimal('file_size_mb', 6, 2)->nullable();
            $table->timestamps();

            $table->unique(['book_id', 'page_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bs_book_pages');
    }
};
