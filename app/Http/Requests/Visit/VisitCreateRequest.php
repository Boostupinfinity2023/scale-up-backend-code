<?php

namespace App\Http\Requests\Visit;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class VisitCreateRequest extends FormRequest
{
    use ApiResponse;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [

            // Customer Details
            "user_id" => "required|integer",
            'visit_type' => 'required|string|in:visit,Re-Visit',
            'reference_type' => 'required|string|in:dealer,architect,mason,lead',
            'reference_id' => 'required|integer',
            'location' => 'required|string',
            'assign_dealer' => 'required|integer',
            'followup_date_from' => 'required|date',
            'followup_date_to' => 'required|date',
            'time' => 'nullable|string',
            'status' => 'required|integer',
            'priority' => 'required|string',
            'remark' => 'nullable|string',

            'requirement' => 'required_if:reference_type,lead|array',

            'requirement.*.quantity' => 'required_if:reference_type,lead|string|max:100',
            'requirement.*.quantity_type' => 'required_if:reference_type,lead|string|max:50',
        ];
    }
    /**
     * Handle a failed validation attempt.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @return void
     *
     * @throws \Illuminate\Http\Exceptions\HttpResponseException
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
