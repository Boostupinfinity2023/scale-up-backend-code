<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop and recreate to ensure correct structure
        Schema::dropIfExists('order_section_quantities');

        Schema::create('order_section_quantities', function (Blueprint $table) {
            $table->id();
            // dealer_order.id is a signed INT, so we use integer() here
            // without a formal FK to avoid MySQL signedness mismatch
            $table->integer('order_id')->index();
            $table->string('section');
            $table->decimal('quantity', 10, 3);
            $table->string('unit');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_section_quantities');
    }
};
