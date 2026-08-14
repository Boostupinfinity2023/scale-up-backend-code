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
        Schema::create('visit_schedule_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('visit_schedule_id');
            $table->string('image_path', 255);
            $table->bigInteger('size')->nullable();
            $table->string('type', 225)->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();

            $table->index('visit_schedule_id');
            $table->index('uploaded_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visit_schedule_images');
    }
};
