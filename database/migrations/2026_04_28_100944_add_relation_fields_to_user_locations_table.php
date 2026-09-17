<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('user_locations', function (Blueprint $table) {
            if (!Schema::hasColumn('user_locations', 'relation_id')) {
                $table->unsignedBigInteger('relation_id')->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('user_locations', 'relation_type')) {
                $table->string('relation_type')->nullable()->after('relation_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_locations', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('user_locations', 'relation_id') ? 'relation_id' : null,
                Schema::hasColumn('user_locations', 'relation_type') ? 'relation_type' : null,
            ]);

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
