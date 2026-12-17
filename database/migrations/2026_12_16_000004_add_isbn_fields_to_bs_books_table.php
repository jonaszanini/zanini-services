<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bs_books', function (Blueprint $table) {
            $table->string('isbn_paperback', 32)->nullable()->after('status');
            $table->string('isbn_hardcover', 32)->nullable()->after('isbn_paperback');
            $table->string('isbn_ebook', 32)->nullable()->after('isbn_hardcover');
            $table->string('kdp_asin', 32)->nullable()->after('isbn_ebook');
            $table->string('lulu_sku_paperback', 64)->nullable()->after('kdp_asin');
            $table->string('lulu_sku_hardcover', 64)->nullable()->after('lulu_sku_paperback');
        });
    }

    public function down(): void
    {
        Schema::table('bs_books', function (Blueprint $table) {
            $table->dropColumn([
                'isbn_paperback',
                'isbn_hardcover',
                'isbn_ebook',
                'kdp_asin',
                'lulu_sku_paperback',
                'lulu_sku_hardcover',
            ]);
        });
    }
};
