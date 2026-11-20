<?php
// app/Http/Requests/StoreActivityRequest.php

namespace App\Http\Requests\Activity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;


class StoreActivityRequest extends FormRequest
{

    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach ([
            'cost',
            'billing_amount',
            'gift_quantity',
            'bill_paid_by_id',
            'meeting_date',
            'meeting_title',
            'social_link',
            'description',
            'customer_name',
            'phone_number',
            'address',
            'city',
            'state',
            'pincode',
            'image',
        ] as $field) {
            if ($this->input($field) === '') {
                $merge[$field] = null;
            }
        }

        if (is_string($this->input('meeting_type'))) {
            $merge['meeting_type'] = trim($this->input('meeting_type'));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules()
    {
        return [
            'activity_type' => 'required|in:meeting,expert_camp,milestone,green_certificate,rim_test,weight_test',

            // Consumer
            'customer_name' => 'required_if:activity_type,rim_test,weight_test|nullable|string|max:255',
            'phone_number' => 'required_if:activity_type,rim_test,weight_test|nullable|string|max:20',
            'customer_role' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'pincode' => 'nullable|string',

            // Meeting
            'meeting_date' => 'nullable|date',
            'meeting_title' => 'nullable|string|max:255',
            'meeting_type' => 'required_if:activity_type,meeting|nullable|string|in:Consumer,Contractor,Architect,Architects,Mason,Mosan,Other',

            // Social
            'is_social_shared' => 'nullable|boolean',
            'social_link' => 'nullable|string',

            // Others
            'description' => 'nullable|string',
            'cost' => 'nullable|numeric',
            'billing_amount' => 'nullable|numeric',
            'bill_paid_by' => 'nullable|in:dealer,self',
            'bill_paid_by_id' => 'nullable|integer|required_if:bill_paid_by,dealer',
            'payment_status' => 'nullable|in:paid,pending,not_done',
            'gifts_used' => 'nullable|string',
            'gift_quantity' => 'nullable|integer',

            // Arrays
            'dealers' => 'nullable|array',
            'dealers.*' => 'integer',

            'attendees' => 'nullable|array',
            'attendees.*.name' => 'required_with:attendees|string',
            'attendees.*.phone' => 'nullable|string',

            'created_by' => 'nullable|exists:users,id',
            // Image — required for rim/weight test
            'image' => 'required_if:activity_type,rim_test,weight_test|nullable|string',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
