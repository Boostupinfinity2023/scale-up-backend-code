<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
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

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
