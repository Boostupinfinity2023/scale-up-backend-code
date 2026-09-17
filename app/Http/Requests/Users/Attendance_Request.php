<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class Attendance_Request extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        return [
            "action_id" => "sometimes|integer",
            'work_mode' => 'sometimes|string|in:home,away,manual',
            "latitude" => "required|string|between:-90,90",
            "longitude" => "required|string|between:-180,180",
            "clock_out" => "sometimes|date",
            "clockIn_address" => "sometimes|string|max:1000",
            "clockOut_address" => "sometimes|string|max:1000",
        ];

    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}