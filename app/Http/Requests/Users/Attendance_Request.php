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
            'work_mode' => 'sometimes|string|in:home,away',
            "latitude" => "required|string|between:-90,90",
            "longitude" => "required|string|between:-180,180",
            "clock_out" => "sometimes|date",
        ];

    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}