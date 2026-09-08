<?php
namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class CompanyRequest extends FormRequest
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
        $companyId = $this->route('company_id');

        return [
            'cmp_id' => $isUpdate
                ? 'sometimes|nullable|string|max:50|unique:companies,cmp_id,' . $companyId
                : 'sometimes|nullable|string|max:50|unique:companies,cmp_id',
            'owner_name' => $isUpdate ? 'sometimes|string|min:2|max:100' : 'required|string|min:2|max:100',
            'company_type' => $isUpdate ? 'sometimes|string|in:Dealer,Architect,Mason,Contractor,Supplier,Other' : 'required|string|in:Dealer,Architect,Mason,Contractor,Supplier,Other',
            'phone' => $isUpdate ? 'sometimes|string|min:8|max:15' : 'required|string|min:8|max:15',
            'alternate_phone' => 'nullable|string|min:8|max:15',
            'address' => 'nullable|string|min:2|max:255',
            'email' => 'nullable|email|max:255',
            'gst_number' => 'sometimes|string|min:5|max:150',
            'city' => 'nullable|string|min:2|max:255',
            'state' => 'nullable|string|min:2|max:255',
            'pincode' => 'nullable|string|min:6|max:6',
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