<?php
namespace App\Http\Requests\Lead;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class LeadRequest extends FormRequest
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
     * Normalize optional empty values before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'estimated_construction_area' => $this->filled('estimated_construction_area')
                ? $this->input('estimated_construction_area')
                : null,
            'cement_brand' => $this->filled('cement_brand')
                ? $this->input('cement_brand')
                : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = in_array($this->method(), ['PUT', 'PATCH']);
        return [
            'customer_name' => $isUpdate ? 'sometimes|string|min:2|max:50' : 'required|string|min:2|max:50',
            'phone_number' => $isUpdate
                ? 'sometimes|string|min:8|max:15'
                : 'required|string|min:8|max:15|unique:leads,phone_number',
            'email' => $isUpdate ? 'nullable|email|max:255' : 'nullable|email|max:255',
            'address' => 'required|string|min:2|max:500',

            'pin_code' => 'required|string|max:10',
            'state' => 'required|string|max:100',
            'district' => 'required|string|max:100',
            'taluka' => 'required|string|max:100',

            'interaction_type' => 'required|in:Visit,Online',

            'stage_of_construction' => 'sometimes|string',
            'estimated_construction_area' => $isUpdate
                ? 'nullable|numeric|min:0'
                : 'required|numeric|min:0',
            'cement_brand' => $isUpdate
                ? 'nullable|string|max:255'
                : 'required|string|max:255',
            'lead_status' => 'required|in:open,won,lost',
            'client_interest' => 'required|in:hot,warm,cold',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            // Deal Volume
            'deal_quantity' => 'nullable|numeric',
            'deal_unit' => 'nullable|string',

            // Immediate Requirement
            'immediate_quantity' => 'nullable|numeric',
            'immediate_unit' => 'nullable|string',

            'agent_id' => 'required|exists:users,id',
            'assign_dealer' => 'required|exists:companies,id',

            'lead_source_type' => 'required|in:Dealer,Architect,Mason,Own,Self',
            'lead_source_id' => 'nullable|exists:companies,id',

            // Remarks
            'remarks' => 'nullable|string',

            // Purchase Date
            'expected_purchase_date' => 'nullable|date',
            'date_of_visit' => 'required|date',

            // 'alternate_phone' => 'nullable|string|min:8|max:15',
            // 'requirement' => 'required|string|min:2|max:500',
            // 'quantity' => 'required|string|min:1|max:300',
            // 'assign_to' => 'required|min:1',
            // 'landmark_sector_locality' => 'required|string|min:2|max:255',
            // 'region' => 'required|string|min:2|max:255',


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