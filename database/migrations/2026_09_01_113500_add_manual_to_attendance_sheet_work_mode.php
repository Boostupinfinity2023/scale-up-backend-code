<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement(
            "ALTER TABLE attendance_sheet MODIFY work_mode SET('home','away','manual') NOT NULL DEFAULT 'away'"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement(
            "ALTER TABLE attendance_sheet MODIFY work_mode SET('home','away') NOT NULL DEFAULT 'away'"
        );
    }
};
