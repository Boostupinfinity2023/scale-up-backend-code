<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * Adds optional customer_role and district fields used by:
     * rim_test, weight_test, milestone, green_certificate activity types.
     */
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->string('customer_role', 100)
                ->nullable()
                ->after('payment_status');

            $table->string('district', 100)
                ->nullable()
                ->after('customer_role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn(['customer_role', 'district']);
        });
    }
};
