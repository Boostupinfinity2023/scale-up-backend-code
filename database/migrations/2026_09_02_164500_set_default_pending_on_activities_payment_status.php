<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE `activities` MODIFY `payment_status` VARCHAR(20) NULL DEFAULT 'pending'");

        DB::table('activities')
            ->where('activity_type', 'meeting')
            ->whereNull('payment_status')
            ->update(['payment_status' => 'pending']);
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `activities` MODIFY `payment_status` VARCHAR(20) NULL DEFAULT NULL");
    }
};
