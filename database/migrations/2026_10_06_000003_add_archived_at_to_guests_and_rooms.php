<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add archive support to guests and rooms. Archived records are hidden
     * from active lists but preserved for historical ledger integrity.
     */
    public function up()
    {
        Schema::table('MoorePark_Guests', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('notes');
            $table->index('archived_at');
        });

        Schema::table('MoorePark_Rooms', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('is_active');
            $table->index('archived_at');
        });
    }

    public function down()
    {
        Schema::table('MoorePark_Guests', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });

        Schema::table('MoorePark_Rooms', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });
    }
};
