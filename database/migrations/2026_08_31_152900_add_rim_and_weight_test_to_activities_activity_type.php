<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE `activities` MODIFY `activity_type` VARCHAR(50) NOT NULL");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE `activities`
            MODIFY `activity_type` ENUM(
                'meeting',
                'expert_camp',
                'milestone',
                'green_certificate'
            ) NOT NULL
        ");
    }
};
