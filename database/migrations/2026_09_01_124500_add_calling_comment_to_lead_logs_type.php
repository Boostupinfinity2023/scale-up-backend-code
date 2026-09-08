<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("
            ALTER TABLE `lead_logs`
            MODIFY `type` ENUM(
                'lead_created',
                'visit_created',
                'comment_added',
                'calling_comment',
                'requirement_added',
                'lead_status_updated'
            ) NOT NULL
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE `lead_logs`
            MODIFY `type` ENUM(
                'lead_created',
                'visit_created',
                'comment_added',
                'requirement_added',
                'lead_status_updated'
            ) NOT NULL
        ");
    }
};
