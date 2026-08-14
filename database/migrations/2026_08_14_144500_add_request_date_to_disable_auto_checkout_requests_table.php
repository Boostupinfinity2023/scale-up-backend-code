<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('disable_auto_checkout_requests', function (Blueprint $table) {
            $table->date('request_date')->nullable()->after('attendance_id');
        });

        DB::statement('UPDATE disable_auto_checkout_requests SET request_date = DATE(requested_at) WHERE request_date IS NULL');

        $keepIds = DB::table('disable_auto_checkout_requests')
            ->selectRaw('MIN(id) as id')
            ->groupBy('user_id', 'request_date')
            ->pluck('id');

        if ($keepIds->isNotEmpty()) {
            DB::table('disable_auto_checkout_requests')
                ->whereNotIn('id', $keepIds)
                ->delete();
        }

        DB::statement('ALTER TABLE disable_auto_checkout_requests MODIFY request_date DATE NOT NULL');

        Schema::table('disable_auto_checkout_requests', function (Blueprint $table) {
            $table->unique(['user_id', 'request_date'], 'disable_auto_checkout_user_day_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('disable_auto_checkout_requests', function (Blueprint $table) {
            $table->dropUnique('disable_auto_checkout_user_day_unique');
            $table->dropColumn('request_date');
        });
    }
};
