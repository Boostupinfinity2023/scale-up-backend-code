<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dealer_order', function (Blueprint $table) {
            // Drop indexes that reference 'date' before dropping the column
            $table->dropIndex('idx_date');
            $table->dropIndex('idx_dealer_date');
        });

        Schema::table('dealer_order', function (Blueprint $table) {
            $columnsToDrop = [];

            // Only drop columns that still exist
            foreach (['deal_quantity', 'deal_unit', 'date', 'time', 'sections'] as $col) {
                if (Schema::hasColumn('dealer_order', $col)) {
                    $columnsToDrop[] = $col;
                }
            }

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }

    public function down(): void
    {
        Schema::table('dealer_order', function (Blueprint $table) {
            $table->date('date')->nullable();
            $table->time('time')->nullable();
            $table->integer('deal_quantity')->nullable();
            $table->text('deal_unit')->nullable();
            $table->json('sections')->nullable();
            $table->index('date', 'idx_date');
            $table->index(['dealer_id', 'date'], 'idx_dealer_date');
        });
    }
};
