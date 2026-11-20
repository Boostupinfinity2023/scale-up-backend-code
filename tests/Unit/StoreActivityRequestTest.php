<?php

namespace Tests\Unit;

use App\Http\Requests\Activity\StoreActivityRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreActivityRequestTest extends TestCase
{
    private function validate(array $data)
    {
        $request = StoreActivityRequest::create('/api/v2/activities/create', 'POST', $data);
        $request->setContainer($this->app);

        $prepare = new \ReflectionMethod($request, 'prepareForValidation');
        $prepare->setAccessible(true);
        $prepare->invoke($request);

        return Validator::make($request->all(), $request->rules());
    }

    public function test_milestone_passes_without_meeting_type(): void
    {
        $validator = $this->validate([
            'activity_type' => 'milestone',
            'customer_name' => 'Test Consumer',
            'phone_number' => '9898989898',
            'address' => 'Street 1',
            'city' => 'Ludhiana',
            'state' => 'Punjab',
            'pincode' => '141001',
            'cost' => '250',
            'is_social_shared' => true,
            'social_link' => '',
            'meeting_date' => '',
            'billing_amount' => '',
            'image' => 'test-image.jpeg',
        ]);

        $this->assertTrue($validator->passes(), json_encode($validator->errors()->toArray()));
        $this->assertNull($validator->validated()['meeting_date'] ?? null);
        $this->assertNull($validator->validated()['social_link'] ?? null);
        $this->assertNull($validator->validated()['billing_amount'] ?? null);
    }

    public function test_green_certificate_passes_without_meeting_type(): void
    {
        $validator = $this->validate([
            'activity_type' => 'green_certificate',
            'customer_name' => 'Go Green User',
            'phone_number' => '9876543210',
            'address' => 'Green Street',
            'city' => 'Chandigarh',
            'state' => 'Chandigarh',
            'pincode' => '160001',
            'cost' => '',
            'is_social_shared' => false,
            'social_link' => '',
            'meeting_date' => '',
            'image' => 'green.jpeg',
        ]);

        $this->assertTrue($validator->passes(), json_encode($validator->errors()->toArray()));
        $this->assertNull($validator->validated()['cost'] ?? null);
    }

    public function test_meeting_requires_meeting_type(): void
    {
        $validator = $this->validate([
            'activity_type' => 'meeting',
            'meeting_title' => 'Team meet',
            'meeting_date' => '2026-11-20',
            'billing_amount' => '100',
            'bill_paid_by' => 'self',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('meeting_type', $validator->errors()->toArray());
    }

    public function test_meeting_accepts_mason_label(): void
    {
        $validator = $this->validate([
            'activity_type' => 'meeting',
            'meeting_title' => 'Mason meet',
            'meeting_date' => '2026-11-20',
            'meeting_type' => 'Mason',
            'billing_amount' => '100',
            'bill_paid_by' => 'self',
            'dealers' => [7488],
            'attendees' => [['name' => 'Att 1', 'phone' => '9898989898']],
        ]);

        $this->assertTrue($validator->passes(), json_encode($validator->errors()->toArray()));
    }
}
