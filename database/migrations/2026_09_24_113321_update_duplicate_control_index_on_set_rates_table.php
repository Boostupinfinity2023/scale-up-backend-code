<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('set_rates', function (Blueprint $table) {
            $table->dropUnique('duplicate_control');
            $table->unique(['entries_type', 'state', 'role_id'], 'duplicate_control');
        });
    }

    public function down(): void
    {
        Schema::table('set_rates', function (Blueprint $table) {
            $table->dropUnique('duplicate_control');
            $table->unique(['amount', 'entries_type'], 'duplicate_control');
        });
    }
};
