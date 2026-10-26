<?php

use App\Models\company\companyModule;
use App\Services\Company\CompanyService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('companies');
    Schema::create('companies', function (Blueprint $table) {
        $table->id();
        $table->string('cmp_id')->nullable();
        $table->string('owner_name');
        $table->string('company_type');
        $table->string('phone');
        $table->string('alternate_phone')->nullable();
        $table->text('address')->nullable();
        $table->string('email')->nullable();
        $table->string('gst_number')->nullable();
        $table->string('city')->nullable();
        $table->string('state')->nullable();
        $table->string('pincode', 6)->nullable();
        $table->string('ip_address')->nullable();
        $table->date('dob')->nullable();
        $table->string('status')->nullable();
    });

    DB::table('companies')->delete();
});

test('it creates multiple companies when a bulk payload is sent', function () {
    $service = app(CompanyService::class);

    $payload = [
        [
            'owner_name' => 'Alpha Builder',
            'company_type' => 'Dealer',
            'phone' => '9876543210',
            'alternate_phone' => '9988776655',
            'address' => 'Sector 12',
            'email' => 'alpha@example.com',
            'city' => 'Delhi',
            'state' => 'Delhi',
            'pincode' => '110001',
        ],
        [
            'owner_name' => 'Beta Builder',
            'company_type' => 'Contractor',
            'phone' => '9876543211',
            'alternate_phone' => '9988776656',
            'address' => 'Sector 13',
            'email' => 'beta@example.com',
            'city' => 'Jaipur',
            'state' => 'Rajasthan',
            'pincode' => '302001',
        ],
    ];

    $result = $service->createCompany($payload);

    expect($result['status'])->toBe('success')
        ->and(companyModule::count())->toBe(2)
        ->and($result['data'])->toHaveCount(2)
        ->and($result['message'])->toBe('Companies created successfully.');
});

test('it updates multiple companies when a bulk status payload is sent', function () {
    $service = app(CompanyService::class);

    $first = companyModule::create([
        'owner_name' => 'Alpha Builder',
        'company_type' => 'Dealer',
        'phone' => '9876543210',
    ]);

    $second = companyModule::create([
        'owner_name' => 'Beta Builder',
        'company_type' => 'Contractor',
        'phone' => '9876543211',
    ]);

    $result = $service->updateStatus([$first->id, $second->id], 'inactive');

    expect($result['status'])->toBe('success')
        ->and($result['data'])->toHaveCount(2)
        ->and($result['message'])->toBe('Companies deactivated successfully.')
        ->and(companyModule::whereIn('id', [$first->id, $second->id])->pluck('status')->all())->toBe(['inactive', 'inactive']);
});

test('it accepts the frontend bulk status route payload without a company id in the url', function () {
    $this->withoutMiddleware();

    $first = companyModule::create([
        'owner_name' => 'Alpha Builder',
        'company_type' => 'Dealer',
        'phone' => '9876543210',
    ]);

    $second = companyModule::create([
        'owner_name' => 'Beta Builder',
        'company_type' => 'Contractor',
        'phone' => '9876543211',
    ]);

    $response = $this->putJson('/api/v1/company/status', [
        'ids' => [$first->id, $second->id],
        'status' => 'inactive',
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Companies deactivated successfully.');
});
