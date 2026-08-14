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
        Schema::create('disable_auto_checkout_requests', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->unsignedBigInteger('attendance_id');
            $table->timestamp('requested_at');
            $table->text('reason');
            $table->string('status', 32)->default('pending');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('attendance_id')->references('id')->on('attendance_sheet');

            $table->unique(['user_id', 'attendance_id'], 'disable_auto_checkout_user_attendance_unique');
            $table->index('status', 'disable_auto_checkout_status_index');
            $table->index('requested_at', 'disable_auto_checkout_requested_at_index');
            $table->index('created_at', 'disable_auto_checkout_created_at_index');
            $table->index(['status', 'created_at'], 'disable_auto_checkout_status_created_index');
            $table->index(['attendance_id', 'status'], 'disable_auto_checkout_attendance_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disable_auto_checkout_requests');
    }
};
