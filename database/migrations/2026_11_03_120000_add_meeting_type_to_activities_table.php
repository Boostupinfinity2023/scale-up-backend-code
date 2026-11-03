<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->string('meeting_type', 100)
                ->nullable()
                ->after('meeting_title');
        });

        // Backfill existing meetings based on meeting_title
        DB::table('activities')
            ->where('activity_type', 'meeting')
            ->whereNull('meeting_type')
            ->where(function ($q) {
                $q->whereRaw("LOWER(meeting_title) LIKE '%consumer%'")
                  ->orWhereRaw("LOWER(meeting_title) LIKE '%customer%'")
                  ->orWhereRaw("LOWER(meeting_title) LIKE '%costomer%'")
                  ->orWhereRaw("LOWER(meeting_title) LIKE '%coustomer%'");
            })
            ->update(['meeting_type' => 'Consumer']);

        DB::table('activities')
            ->where('activity_type', 'meeting')
            ->whereNull('meeting_type')
            ->where(function ($q) {
                $q->whereRaw("LOWER(meeting_title) LIKE '%contract%'")
                  ->orWhereRaw("LOWER(meeting_title) LIKE '%cont %'");
            })
            ->update(['meeting_type' => 'Contractor']);

        DB::table('activities')
            ->where('activity_type', 'meeting')
            ->whereNull('meeting_type')
            ->where(function ($q) {
                $q->whereRaw("LOWER(meeting_title) LIKE '%arch%'")
                  ->orWhereRaw("LOWER(meeting_title) LIKE '% ar %'")
                  ->orWhereRaw("LOWER(meeting_title) LIKE 'ar.%'");
            })
            ->update(['meeting_type' => 'Architects']);

        DB::table('activities')
            ->where('activity_type', 'meeting')
            ->whereNull('meeting_type')
            ->where(function ($q) {
                $q->whereRaw("LOWER(meeting_title) LIKE '%mason%'")
                  ->orWhereRaw("LOWER(meeting_title) LIKE '%masan%'");
            })
            ->update(['meeting_type' => 'Mosan']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn('meeting_type');
        });
    }
};

