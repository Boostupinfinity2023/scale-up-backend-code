<?php

use App\Models\User;
use App\Services\ReportGenerate\Exports\LeadExportReport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config()->set('database.default', 'sqlite');
    config()->set('database.connections.sqlite', [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ]);

    DB::purge();
    DB::connection()->getPdo()->sqliteCreateFunction('CURDATE', function () {
        return date('Y-m-d');
    });

    Schema::create('usr_roles', function (Blueprint $table) {
        $table->id();
        $table->string('role_name');
    });

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('user_name');
        $table->string('contact_number')->nullable();
        $table->string('email')->nullable();
        $table->string('password')->nullable();
        $table->unsignedBigInteger('role_id')->nullable();
        $table->unsignedBigInteger('parent_user_id')->nullable();
        $table->string('zone')->nullable();
        $table->timestamps();
    });

    Schema::create('companies', function (Blueprint $table) {
        $table->id();
        $table->string('cmp_id')->nullable();
        $table->string('owner_name')->nullable();
        $table->string('phone')->nullable();
        $table->string('city')->nullable();
    });

    Schema::create('leads', function (Blueprint $table) {
        $table->id();
        $table->string('customer_name')->nullable();
        $table->string('phone_number')->nullable();
        $table->string('email')->nullable();
        $table->string('lead_status')->nullable();
        $table->string('call_status')->nullable();
        $table->string('state')->nullable();
        $table->unsignedBigInteger('agent_id')->nullable();
        $table->unsignedBigInteger('create_by')->nullable();
        $table->unsignedBigInteger('assign_dealer')->nullable();
        $table->unsignedBigInteger('lead_source_id')->nullable();
        $table->string('lead_source_type')->nullable();
        $table->string('client_interest')->nullable();
        $table->string('estimated_construction_area')->nullable();
        $table->string('cement_brand')->nullable();
        $table->string('deal_quantity')->nullable();
        $table->string('deal_unit')->nullable();
        $table->string('expected_purchase_date')->nullable();
        $table->string('consumer_finance')->nullable();
        $table->string('pin_code')->nullable();
        $table->string('district')->nullable();
        $table->string('taluka')->nullable();
        $table->string('address')->nullable();
        $table->string('remarks')->nullable();
        $table->timestamp('created_at')->nullable();
        $table->timestamp('updated_at')->nullable();
    });

    Schema::create('lead_logs', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('lead_id');
        $table->string('type');
        $table->text('description')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->unsignedBigInteger('reference_id')->nullable();
        $table->timestamp('created_at')->nullable();
    });

    Schema::create('lead_comments', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('source_id');
        $table->string('source_type');
        $table->unsignedBigInteger('parent_id')->nullable();
        $table->text('comment')->nullable();
        $table->date('followup_date')->nullable();
        $table->time('followup_time')->nullable();
        $table->unsignedBigInteger('added_by')->nullable();
        $table->timestamp('created_at')->nullable();
    });

    Schema::create('requirement_bucket', function (Blueprint $table) {
        $table->id();
        $table->string('source_type')->nullable();
        $table->unsignedBigInteger('source_id')->nullable();
        $table->string('quantity')->nullable();
        $table->string('status')->nullable();
        $table->timestamp('created_at')->nullable();
    });

    Schema::create('visit_schedules', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('reference_id')->nullable();
        $table->string('reference_type')->nullable();
    });
});

test('lead export includes the calling remark author name', function () {
    DB::table('usr_roles')->insert([
        ['id' => 4, 'role_name' => 'Admin'],
        ['id' => 1, 'role_name' => 'Sale Agent'],
    ]);

    $admin = User::create([
        'id' => 1,
        'user_name' => 'System Admin',
        'role_id' => 4,
        'email' => 'admin@example.com',
        'password' => bcrypt('password'),
    ]);

    $caller = User::create([
        'id' => 2,
        'user_name' => 'Chiya',
        'role_id' => 1,
        'email' => 'chiya@example.com',
        'password' => bcrypt('password'),
    ]);

    DB::table('users')->insert([
        'id' => 3,
        'user_name' => 'Assigned User',
        'role_id' => 1,
        'zone' => 'North',
    ]);

    DB::table('companies')->insert([
        'id' => 10,
        'cmp_id' => 'C-100',
        'owner_name' => 'Test Dealer',
        'phone' => '9999999999',
        'city' => 'Pune',
    ]);

    DB::table('leads')->insert([
        'id' => 1,
        'customer_name' => 'Test Customer',
        'phone_number' => '1234567890',
        'email' => 'customer@example.com',
        'lead_status' => 'open',
        'call_status' => 'answered',
        'state' => 'Maharashtra',
        'agent_id' => 3,
        'create_by' => 1,
        'assign_dealer' => 10,
        'lead_source_id' => 1,
        'lead_source_type' => 'Self',
        'client_interest' => 'Residential',
        'estimated_construction_area' => '1200',
        'cement_brand' => 'UltraTech',
        'deal_quantity' => '50',
        'deal_unit' => 'tons',
        'expected_purchase_date' => '2026-11-01',
        'consumer_finance' => 'Yes',
        'pin_code' => '411001',
        'district' => 'Pune',
        'taluka' => 'Pune City',
        'address' => 'Test Address',
        'remarks' => 'General remark',
        'created_at' => now(),
    ]);

    DB::table('lead_logs')->insert([
        'id' => 1,
        'lead_id' => 1,
        'type' => 'lead_created',
        'description' => 'Lead created',
        'user_id' => 1,
        'reference_id' => 1,
        'created_at' => now(),
    ]);

    DB::table('lead_comments')->insert([
        'id' => 1,
        'source_id' => 1,
        'source_type' => 'calling',
        'parent_id' => null,
        'comment' => 'Follow up on Monday',
        'followup_date' => null,
        'added_by' => 2,
        'created_at' => now(),
    ]);

    $this->actingAs($admin);

    $handle = fopen('php://temp', 'r+');
    $report = new LeadExportReport();
    $report->export($handle, []);

    rewind($handle);
    $csv = stream_get_contents($handle);

    expect($csv)->toContain('Calling Add By')
        ->and($csv)->toContain('Chiya')
        ->and($csv)->toContain('Follow up on Monday');
});
