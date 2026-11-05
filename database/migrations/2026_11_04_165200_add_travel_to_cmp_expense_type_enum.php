<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE cmp_expense MODIFY COLUMN type ENUM('night', 'meeting', 'milestone', 'other', 'travel') NOT NULL DEFAULT 'other'");
    }

    public function down(): void
    {
        DB::table('cmp_expense')->where('type', 'travel')->update(['type' => 'other']);
        DB::statement("ALTER TABLE cmp_expense MODIFY COLUMN type ENUM('night', 'meeting', 'milestone', 'other') NOT NULL DEFAULT 'other'");
    }
};
