<?php

use App\Enums\UserZone;
use App\Http\Requests\Users\CreateUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\Users\User;
use App\Repositories\Users\UserRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    Schema::dropIfExists('usr_roles');
    Schema::create('usr_roles', function (Blueprint $table) {
        $table->id();
        $table->string('role_name');
    });
    DB::table('usr_roles')->insert(['id' => 1, 'role_name' => 'Admin']);

    Schema::dropIfExists('users');
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('user_name')->nullable();
        $table->string('contact_number')->nullable();
        $table->string('email')->nullable();
        $table->string('device_name')->nullable();
        $table->string('device_id')->nullable();
        $table->string('registered_device_id')->nullable();
        $table->string('password')->nullable();
        $table->unsignedBigInteger('role_id')->nullable();
        $table->unsignedBigInteger('parent_user_id')->nullable();
        $table->string('status')->default('active');
        $table->string('last_modification_ip')->nullable();
        $table->string('country')->nullable();
        $table->string('state')->nullable();
        $table->string('zone')->nullable();
        $table->string('city')->nullable();
        $table->string('pin')->nullable();
        $table->text('address')->nullable();
        $table->date('joining_date')->nullable();
        $table->unsignedBigInteger('create_by')->nullable();
    });

    Schema::dropIfExists('usr_additional_information');
    Schema::create('usr_additional_information', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('usr_id');
        $table->string('adhar_card_number')->nullable();
        $table->string('pan_card_number')->nullable();
        $table->string('account_number')->nullable();
        $table->string('driving_license_number')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('usr_assigned_company');
    Schema::create('usr_assigned_company', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('usr_id');
        $table->unsignedBigInteger('cmp_id');
        $table->timestamps();
    });
});

test('UserZone enum provides expected options for Punjab and Himachal Pradesh', function () {
    $options = UserZone::all();

    expect($options)->toHaveKey('Punjab');
    expect($options)->toHaveKey('Himachal Pradesh');
    expect($options['Punjab'])->toEqual([
        'North Punjab',
        'South East Punjab',
        'South West Punjab',
    ]);
    expect($options['Himachal Pradesh'])->toEqual([
        'Kangra',
        'Mandi',
        'Shimla',
    ]);
});

test('CreateUserRequest requires zone for Punjab and Himachal Pradesh and validates allowed values', function ($state, $zone, $shouldPass) {
    $data = [
        'user_name' => 'Test User',
        'contact_number' => '9876543210',
        'email' => 'test@example.com',
        'password' => 'secret123',
        'role_id' => 1,
        'country' => 'India',
        'state' => $state,
        'zone' => $zone,
        'city' => 'Sample City',
        'pin' => '123456',
        'address' => 'Sample Address',
    ];

    $request = new CreateUserRequest();
    $request->merge($data);

    $validator = Validator::make($data, $request->rules(), $request->messages());

    expect(!$validator->fails())->toBe($shouldPass);
})->with([
    // Punjab tests
    ['Punjab', null, false],
    ['Punjab', '', false],
    ['Punjab', 'Invalid Zone', false],
    ['Punjab', 'Mandi', false],
    ['Punjab', 'North Punjab', true],
    ['Punjab', 'South East Punjab', true],
    ['Punjab', 'South West Punjab', true],

    // Himachal Pradesh tests
    ['Himachal Pradesh', null, false],
    ['Himachal Pradesh', '', false],
    ['Himachal Pradesh', 'Invalid Zone', false],
    ['Himachal Pradesh', 'North Punjab', false],
    ['Himachal Pradesh', 'Kangra', true],
    ['Himachal Pradesh', 'Mandi', true],
    ['Himachal Pradesh', 'Shimla', true],

    // Other states
    ['Haryana', null, true],
    ['Haryana', '', true],
    ['Delhi', null, true],
]);

test('UpdateUserRequest validates zone when state or zone is included in payload', function ($state, $zone, $shouldPass) {
    $request = new UpdateUserRequest();
    $data = [];
    if ($state !== 'NOT_SET') {
        $data['state'] = $state;
    }
    if ($zone !== 'NOT_SET') {
        $data['zone'] = $zone;
    }

    $request->merge($data);
    $validator = Validator::make($data, $request->rules(), $request->messages());

    expect(!$validator->fails())->toBe($shouldPass);
})->with([
    // State provided as Punjab without zone or with invalid zone
    ['Punjab', 'NOT_SET', false],
    ['Punjab', null, false],
    ['Punjab', '', false],
    ['Punjab', 'Invalid Zone', false],
    ['Punjab', 'Kangra', false],
    ['Punjab', 'North Punjab', true],

    // State provided as Himachal Pradesh
    ['Himachal Pradesh', 'NOT_SET', false],
    ['Himachal Pradesh', null, false],
    ['Himachal Pradesh', 'Mandi', true],

    // State other than those two
    ['Delhi', 'NOT_SET', true],
    ['Delhi', null, true],

    // Neither state nor zone in payload (e.g. updating user_name only)
    ['NOT_SET', 'NOT_SET', true],
]);

test('UserRepository create and update includes zone in payload', function () {
    $repo = new UserRepository();

    // Create user with zone
    $createData = [
        'user_name' => 'Zone Test User ' . uniqid(),
        'contact_number' => '9876543210',
        'email' => 'zone_' . uniqid() . '@example.com',
        'password' => 'secret123',
        'role_id' => 1,
        'country' => 'India',
        'state' => 'Punjab',
        'zone' => 'North Punjab',
        'city' => 'Amritsar',
        'pin' => '143001',
        'address' => 'Mall Road',
    ];

    $result = $repo->create($createData);
    expect($result['status'])->toBeTrue();

    $user = User::where('email', $createData['email'])->first();
    expect($user)->not->toBeNull();
    expect($user->zone)->toBe('North Punjab');

    // Update user zone
    $updatedUser = $repo->update($user->id, [
        'zone' => 'South East Punjab',
    ]);

    expect($updatedUser->zone)->toBe('South East Punjab');
    expect(User::find($user->id)->zone)->toBe('South East Punjab');

    // Cleanup
    $user->delete();
});

test('UserController zoneOptions returns 200 with all state zone options', function () {
    $controller = app(\App\Http\Controllers\Users\UserController::class);
    $response = $controller->zoneOptions();

    expect($response->getStatusCode())->toBe(200);
    $content = json_decode($response->getContent(), true);
    expect($content['success'])->toBeTrue();
    expect($content['data'])->toHaveKey('Punjab');
    expect($content['data'])->toHaveKey('Himachal Pradesh');
    expect($content['data']['Punjab'])->toEqual([
        'North Punjab',
        'South East Punjab',
        'South West Punjab',
    ]);
    expect($content['data']['Himachal Pradesh'])->toEqual([
        'Kangra',
        'Mandi',
        'Shimla',
    ]);
});

