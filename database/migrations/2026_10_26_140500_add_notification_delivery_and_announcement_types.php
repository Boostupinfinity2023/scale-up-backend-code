<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('announcements', 'type')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->string('type', 32)->nullable()->after('title');
            });
        }

        if (!Schema::hasColumn('dealer_order', 'delivery_status')) {
            Schema::table('dealer_order', function (Blueprint $table) {
                $table->string('delivery_status', 32)->default('pending')->after('remarks');
            });
        }

        $now = now();
        $types = [
            ['type' => 'followup', 'description' => 'Lead follow-up due', 'icon' => 'phone', 'color' => 'blue'],
            ['type' => 'dealer.delivery', 'description' => 'Dealer order delivery status', 'icon' => 'truck', 'color' => 'orange'],
        ];

        foreach ($types as $type) {
            $exists = DB::table('notification_types')->where('type', $type['type'])->exists();
            if ($exists) {
                continue;
            }

            DB::table('notification_types')->insert([
                'type' => $type['type'],
                'description' => $type['description'],
                'icon' => $type['icon'],
                'color' => $type['color'],
                'is_active' => 1,
                'created_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('announcements', 'type')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }

        if (Schema::hasColumn('dealer_order', 'delivery_status')) {
            Schema::table('dealer_order', function (Blueprint $table) {
                $table->dropColumn('delivery_status');
            });
        }

        DB::table('notification_types')->whereIn('type', ['followup', 'dealer.delivery'])->delete();
    }
};
