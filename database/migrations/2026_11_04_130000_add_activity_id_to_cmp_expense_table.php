<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cmp_expense', function (Blueprint $table) {
            if (!Schema::hasColumn('cmp_expense', 'activity_id')) {
                $table->unsignedBigInteger('activity_id')->nullable()->after('type')->index();
            }
        });

        // Retroactively link known past meeting/milestone expenses to activities if matching
        $expenses = DB::table('cmp_expense')
            ->whereNull('activity_id')
            ->whereIn('type', ['meeting', 'milestone'])
            ->get();

        foreach ($expenses as $exp) {
            $act = DB::table('activities')
                ->where('created_by', $exp->add_by)
                ->where(function ($q) use ($exp) {
                    $q->where('billing_amount', $exp->price)
                      ->orWhere('cost', $exp->price);
                })
                ->first();

            if ($act) {
                DB::table('cmp_expense')->where('id', $exp->id)->update([
                    'activity_id' => $act->id
                ]);

                // Also populate file_buckets if activity has image
                if (!empty($act->image)) {
                    $exists = DB::table('file_buckets')
                        ->where('ref_table', 'cmp_expense')
                        ->where('ref_id', $exp->id)
                        ->exists();

                    if (!$exists) {
                        DB::table('file_buckets')->insert([
                            'file_name'    => $act->image,
                            'size'         => 0,
                            'hash_id'      => base64_encode($act->image),
                            'type'         => 'image/jpeg',
                            'ref_table'    => 'cmp_expense',
                            'ref_id'       => $exp->id,
                            'ip_address'   => '127.0.0.1',
                            'access_type'  => 'public',
                            'storage_type' => 'public',
                            'usr_id'       => $exp->add_by,
                            'meta_data'    => json_encode([
                                'hash'         => base64_encode($act->image),
                                'size'         => 0,
                                'type'         => 'image/jpeg',
                                'ref_id'       => $exp->id,
                                'ref_table'    => 'cmp_expense',
                                'access_type'  => 'public',
                                'storage_type' => 'public',
                                'source'       => 'activity',
                                'activity_id'  => $act->id,
                            ]),
                            'created_at'   => now(),
                            'updated_at'   => now(),
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cmp_expense', function (Blueprint $table) {
            if (Schema::hasColumn('cmp_expense', 'activity_id')) {
                $table->dropColumn('activity_id');
            }
        });
    }
};

