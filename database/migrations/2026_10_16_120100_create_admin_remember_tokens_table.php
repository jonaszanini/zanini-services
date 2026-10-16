<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hashed remember-me tokens for the single hardcoded admin.
     * This is not a users table: credentials stay in the environment.
     */
    public function up()
    {
        Schema::create('admin_remember_tokens', function (Blueprint $table) {
            $table->id();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('admin_remember_tokens');
    }
};
