<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;
use App\Enums\UserZone;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class CreateUserRequest extends FormRequest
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
    public function rules()
    {
        return [
            'user_name' => 'required|string|max:255',
            'contact_number' => 'required|numeric',
            'email' => 'required|email',
            'password' => 'required|min:6',
            'role_id' => 'required|numeric|exists:usr_roles,id',
            // 'parent_user_id' => 'required_if:role_id,1,2|nullable|numeric',
            'parent_user_id' => 'sometimes|nullable|numeric',
            'country' => 'required|string',
            'state' => 'required|string',
            'zone' => [
                Rule::requiredIf(function () {
                    return UserZone::isZoneRequiredForState($this->input('state'));
                }),
                'nullable',
                'string',
                'max:100',
                function ($attribute, $value, $fail) {
                    $state = $this->input('state');
                    $allowedZones = UserZone::getZonesForState($state);

                    if ($allowedZones !== null && !blank($value)) {
                        if (!in_array($value, $allowedZones, true)) {
                            $fail("The selected {$attribute} is invalid for {$state}. Allowed options: " . implode(', ', $allowedZones) . '.');
                        }
                    }
                },
            ],
            'city' => 'required|string',
            'pin' => 'required|numeric|digits_between:4,10',
            'address' => 'required|string|max:500',
            'device_name' => 'sometimes|nullable|string',
            'device_id' => 'sometimes|nullable|string',
            'joining_date' => 'sometimes|nullable|date',

            'additional_info' => 'sometimes|array',

            'additional_info.adhar_card_number' => 'sometimes|nullable|numeric|digits:12',
            'additional_info.pan_card_number' => 'sometimes|nullable|string|size:10|regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/',
            'additional_info.account_number' => 'sometimes|nullable|numeric|digits_between:8,20',
            'additional_info.driving_license_number' => 'sometimes|nullable|string|max:20',

            'company_ids' => 'sometimes|array',
            'company_ids.*' => 'exists:companies,id',

            "user_documents.adharcard" => 'sometimes|nullable|string',
            "user_documents.pancard" => 'sometimes|nullable|string',
            "user_documents.bank_passbook" => 'sometimes|nullable|string',
            "user_documents.driving_license" => 'sometimes|nullable|string'
        ];
    }

    public function messages(): array
    {
        return [
            'zone.required' => 'Zone is required for Punjab and Himachal Pradesh.',
            'zone.required_if' => 'Zone is required for Punjab and Himachal Pradesh.',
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
