<?php

use Database\Seeders\BookStudioSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new BookStudioSeeder())->run();
    }

    public function down(): void
    {
        // Tables are dropped by the earlier Book Studio migrations.
    }
};
