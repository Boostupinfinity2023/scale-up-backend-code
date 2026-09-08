<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('lead_comments', function (Blueprint $table) {
            $table->date('followup_date')->nullable()->after('comment');
            $table->time('followup_time')->nullable()->after('followup_date');
        });
    }

    public function down(): void
    {
        Schema::table('lead_comments', function (Blueprint $table) {
            $table->dropColumn(['followup_date', 'followup_time']);
        });
    }
};
