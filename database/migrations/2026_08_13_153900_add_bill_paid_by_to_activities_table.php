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
        Schema::table('activities', function (Blueprint $table) {
            $table->string('bill_paid_by', 20)
                ->nullable()
                ->after('billing_amount');
            $table->unsignedBigInteger('bill_paid_by_id')
                ->nullable()
                ->after('bill_paid_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn(['bill_paid_by', 'bill_paid_by_id']);
        });
    }
};
