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
            "dealer_id"              => "required|integer",
            "expected_date"          => "required|date",
            "remarks"                => "nullable|string",
            "sections"               => "required|array|min:1",
            "sections.*.section"     => "required|string",
            "sections.*.quantity"    => "required|numeric|min:0",
            "sections.*.unit"        => "required|string",
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
