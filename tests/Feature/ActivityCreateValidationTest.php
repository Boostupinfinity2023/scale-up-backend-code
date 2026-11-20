<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class ActivityCreateValidationTest extends TestCase
{
    public function test_milestone_and_green_certificate_pass_form_request_via_http(): void
    {
        // Ensure request reaches FormRequest validation (auth bypassed).
        $this->withoutMiddleware();

        $milestone = $this->postJson('/api/v2/activities/create', [
            'activity_type' => 'milestone',
            'customer_name' => 'Milestone User',
            'phone_number' => '9898989898',
            'address' => 'Street 1',
            'city' => 'Ludhiana',
            'state' => 'Punjab',
            'pincode' => '141001',
            'cost' => '250',
            'is_social_shared' => true,
            'social_link' => '',
            'meeting_date' => '',
            'meeting_title' => '',
            'billing_amount' => '',
            'image' => 'milestone-test.jpeg',
        ]);

        // 422 would mean validation still broken. Any other status means request passed FormRequest.
        $this->assertNotEquals(
            422,
            $milestone->getStatusCode(),
            'Milestone should not fail validation: ' . $milestone->getContent()
        );

        $green = $this->postJson('/api/v2/activities/create', [
            'activity_type' => 'green_certificate',
            'customer_name' => 'Green User',
            'phone_number' => '9876543210',
            'address' => 'Green Street',
            'city' => 'Chandigarh',
            'state' => 'Chandigarh',
            'pincode' => '160001',
            'cost' => '',
            'is_social_shared' => false,
            'social_link' => '',
            'meeting_date' => '',
            'image' => 'green-test.jpeg',
        ]);

        $this->assertNotEquals(
            422,
            $green->getStatusCode(),
            'Go Green should not fail validation: ' . $green->getContent()
        );
    }

    public function test_meeting_without_type_returns_422(): void
    {
        $this->withoutMiddleware();

        $response = $this->postJson('/api/v2/activities/create', [
            'activity_type' => 'meeting',
            'meeting_title' => 'No type',
            'meeting_date' => '2026-11-20',
            'billing_amount' => '100',
            'bill_paid_by' => 'self',
        ]);

        $response->assertStatus(422);
    }
}
