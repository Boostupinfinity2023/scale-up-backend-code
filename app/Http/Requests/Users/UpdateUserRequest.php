<?php
namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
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
        return [
            'user_name'       => 'sometimes|string|max:255',
            'contact_number'  => 'sometimes|numeric|digits_between:8,15',
            'email'           => 'sometimes|email',
            'device_name'     => 'sometimes|string',
            'device_id'       => 'sometimes|string',
            'password'        => 'sometimes|min:6',
            'country'         => 'sometimes|string',
            'state'           => 'sometimes|string',
            'role_id'           => 'sometimes|string',
            'city'            => 'sometimes|string',
            'pin'             => 'sometimes|numeric|digits_between:4,10',
            'address'         => 'sometimes|string|max:500',
            'status'         => 'sometimes|string|min:2|max:10',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
