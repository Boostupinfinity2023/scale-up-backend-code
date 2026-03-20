<?php

namespace App\Http\Requests\Dealer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class OrderCreateRequest extends FormRequest
{
    use ApiResponse;


    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            "dealer_id" => "required|integer",
            "date" => "required|date",
            "time" => "required|string",
            "deal_quantity" => "required|string",
            "deal_unit" => "required|string",
            "expected_date" => "required|date",
            "remarks" => "nullable|string",

        ];
    }
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
