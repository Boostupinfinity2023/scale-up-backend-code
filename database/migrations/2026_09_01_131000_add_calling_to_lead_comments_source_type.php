<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("
            ALTER TABLE `lead_comments`
            MODIFY `source_type` ENUM(
                'lead',
                'visit',
                'calling'
            ) NOT NULL
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE `lead_comments`
            MODIFY `source_type` ENUM(
                'lead',
                'visit'
            ) NOT NULL
        ");
    }
};
