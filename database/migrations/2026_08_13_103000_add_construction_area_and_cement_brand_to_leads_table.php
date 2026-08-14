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
        Schema::table('leads', function (Blueprint $table) {
            $table->decimal('estimated_construction_area', 12, 2)
                ->nullable()
                ->after('stage_of_construction');
            $table->string('cement_brand', 255)
                ->nullable()
                ->after('estimated_construction_area');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn([
                'estimated_construction_area',
                'cement_brand',
            ]);
        });
    }
};
