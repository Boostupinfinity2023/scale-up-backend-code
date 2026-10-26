<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cmp_expense', function (Blueprint $table) {
            $table->enum('type', ['night', 'meeting', 'milestone', 'other'])->default('other')->after('title');
        });

        // Update existing records based on title if applicable
        DB::table('cmp_expense')->whereRaw("LOWER(title) LIKE '%meeting%'")->update(['type' => 'meeting']);
        DB::table('cmp_expense')->whereRaw("LOWER(title) LIKE '%milestone%'")->update(['type' => 'milestone']);
        DB::table('cmp_expense')->whereRaw("LOWER(title) LIKE '%night%'")->update(['type' => 'night']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cmp_expense', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
