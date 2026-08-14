<?php

namespace App\Http\Requests\HRM;

use App\Enums\DisableAutoCheckoutStatus;
use App\Traits\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateDisableAutoCheckoutStatusRequest extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => 'required|integer|exists:disable_auto_checkout_requests,id',
            'status' => [
                'required',
                'string',
                Rule::in([
                    DisableAutoCheckoutStatus::Approved->value,
                    DisableAutoCheckoutStatus::Rejected->value,
                ]),
            ],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
