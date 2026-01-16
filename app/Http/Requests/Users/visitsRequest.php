<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class visitsRequest extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        return [
            "reference_type"       => "sometimes|string|in:lead,company,task", 
            "reference_id"         => "sometimes|integer",
            "requirement"          => "sometimes|string|max:255",
            "quantity"             => "sometimes|string|max:100",
            "status"             => "sometimes|integer",
            "priority"             => "sometimes|in:low,medium,high",
            "followup_mode"        => "sometimes|string|in:online,offline,call,meeting",
            "followup_date_from"   => "sometimes|date|date_format:Y-m-d",
            "followup_date_to"     => "sometimes|date|date_format:Y-m-d|after_or_equal:*.followup_date_from"
        ];

    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}