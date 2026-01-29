<?php
namespace App\Http\Requests\Lead;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class LeadRequest extends FormRequest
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
        $isUpdate = in_array($this->method(), ['PUT', 'PATCH']);
        return [
            'customer_name' => $isUpdate ? 'sometimes|string|min:2|max:50' : 'required|string|min:2|max:50',
            'phone_number' => $isUpdate ? 'sometimes|string|min:8|max:15' : 'required|string|min:8|max:15',
            'alternate_phone' => 'nullable|string|min:8|max:15',
            'requirement' => 'required|string|min:2|max:500',
            'address' => 'required|string|min:2|max:500',
            'quantity' => 'required|string|min:1|max:300',
            'assign_to' => 'required|min:1',
            'email' => $isUpdate ? 'sometimes|email|max:255' : 'required|email|max:255',
            'landmark_sector_locality' => 'required|string|min:2|max:255',
            'region' => 'required|string|min:2|max:255',
            'pin_code' => 'required|string|min:6|max:6',
            'interaction_type'=>'sometimes|string',
            'stage_of_construction'=>'sometimes|string',
            'requirement'=>'sometimes|string',
            'quantity'=>'sometimes|string',
            'region_type'=>'sometimes|string',
            'lead_source_type'=>'sometimes|string',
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