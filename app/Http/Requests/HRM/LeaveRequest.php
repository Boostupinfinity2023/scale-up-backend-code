<?php

namespace App\Http\Requests\HRM;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class LeaveRequest extends FormRequest
{
    use ApiResponse;


    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            "user_id" => "nullable|exists:users,id",
            "leave_type" => "required|string",
            "leave_duration" => "required|string",
            "from_date" => "required|date",
            "to_date" => "required|date",
            "remarks" => "nullable|string",
            "attachmant" => "nullable|string",

        ];
    }
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
