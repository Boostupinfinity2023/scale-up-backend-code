<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\UserZone;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class UpdateUserRequest extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        $userId = $this->route('id');

        $hasStateInRequest = $this->has('state');
        $hasZoneInRequest = $this->has('zone');
        $stateInput = $this->input('state');

        $targetState = $hasStateInRequest
            ? $stateInput
            : ($hasZoneInRequest && $userId ? \App\Models\Users\User::where('id', $userId)->value('state') : null);

        $isZoneRequired = ($hasStateInRequest || $hasZoneInRequest) && UserZone::isZoneRequiredForState($targetState);

        return [
            'user_name' => 'sometimes|string|max:255',
            'contact_number' => 'sometimes|string|max:15',
            'email' => [
                'sometimes',
                'email',
                'max:255',
                // Rule::unique('users', 'email')->ignore($userId)
            ],
            'role_id' => 'sometimes|integer|exists:usr_roles,id',
            'parent_user_id' => 'sometimes|nullable|numeric',
            'country' => 'sometimes|string|max:100',
            'state' => 'sometimes|string|max:100',
            'zone' => [
                Rule::requiredIf(fn () => $isZoneRequired),
                'nullable',
                'string',
                'max:100',
                function ($attribute, $value, $fail) use ($targetState) {
                    $allowedZones = UserZone::getZonesForState($targetState);

                    if ($allowedZones !== null && !blank($value)) {
                        if (!in_array($value, $allowedZones, true)) {
                            $fail("The selected {$attribute} is invalid for {$targetState}. Allowed options: " . implode(', ', $allowedZones) . '.');
                        }
                    }
                },
            ],
            'city' => 'sometimes|string|max:100',
            'pin' => 'sometimes|string|max:10',
            'address' => 'sometimes|string|max:500',
            'adhar_card_number' => 'sometimes|nullable|string|max:12',
            'pan_card_number' => 'sometimes|nullable|string|max:10',
            'account_number' => 'sometimes|nullable|string|max:20',
            'driving_license_number' => 'sometimes|nullable|string|max:20',
            'device_name' => 'sometimes|nullable|string|max:255',
            'device_id' => 'sometimes|nullable|string|max:255',
            'joining_date' => 'sometimes|nullable|date',
            'company_ids' => 'sometimes|array',
            'company_ids.*' => 'integer|exists:companies,id',
        ];
    }

    public function messages(): array
    {
        return [
            'zone.required' => 'Zone is required for Punjab and Himachal Pradesh.',
            'zone.required_if' => 'Zone is required for Punjab and Himachal Pradesh.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
