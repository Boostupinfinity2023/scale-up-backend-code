<?php

namespace App\Http\Requests\Lead;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class LeadCreateRequest extends FormRequest
{
    use ApiResponse;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [

            // Customer Details
            'customer_name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:20|unique:leads,phone_number',
            'email' => 'nullable|email|max:255',
            'address' => 'required|string',

            'pin_code' => 'required|string|max:10',
            'state' => 'required|string|max:100',
            'district' => 'required|string|max:100',
            'taluka' => 'required|string|max:100',

            'interaction_type' => 'required|in:Visit,Online',

            // Construction Details
            'stage_of_construction' => 'required|string',
            'estimated_construction_area' => 'required|numeric|min:0',
            'cement_brand' => 'required|string|max:255',
            'lead_status' => 'required|in:open,won,lost',
            'client_interest' => 'required|in:hot,warm,cold',


            // Deal Volume
            'deal_quantity' => 'nullable|numeric',
            'deal_unit' => 'nullable|string',

            // Immediate Requirement
            'immediate_quantity' => 'nullable|numeric',
            'immediate_unit' => 'nullable|string',

            // Assign
            'agent_id' => 'required|exists:users,id',
            'assign_dealer' => 'required|exists:companies,id',

            // Lead Source
            'lead_source_type' => 'required|in:Dealer,Architect,Mason,Self',
            'lead_source_id' => 'nullable|exists:companies,id',

            // Remarks
            'remarks' => 'nullable|string',

            // Purchase Date
            'expected_purchase_date' => 'nullable|date',
            'date_of_visit' => 'required|date',

            // Finance
            'consumer_finance' => 'nullable|in:yes,no',

            // Image
            'image' => 'nullable|array',
            'image.*' => 'string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'phone_number.unique' => 'Lead already exist with this Phone number',
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @return void
     *
     * @throws \Illuminate\Http\Exceptions\HttpResponseException
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
