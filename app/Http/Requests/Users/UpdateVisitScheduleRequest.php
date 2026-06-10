<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class UpdateVisitScheduleRequest extends FormRequest
{

    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'purpose' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'followup_date_from' => 'nullable|date',
            'visit_mode' => 'sometimes|in:online,visit',
            'followup_date_to' => 'nullable|date|after_or_equal:followup_date_from',
            'time' => 'nullable|string',
            'priority' => 'nullable|string',
            'user_id' => 'nullable|integer|exists:users,id',
        ];
    }

    public function messages(): array
    {
        return [
            'followup_date_to.after_or_equal' => 'Follow-up to date must be after from date',
            'time.date_format' => 'Time must be in HH:MM format',
        ];
    }


    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }

}
