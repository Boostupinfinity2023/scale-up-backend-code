<?php
namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use App\Traits\ApiResponse;
use App\Enums\UserZone;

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

        $singleRules = [
            'cmp_id' => $isUpdate
                ? 'sometimes|nullable|string|max:50|unique:companies,cmp_id,' . $companyId
                : 'sometimes|nullable|string|max:50|unique:companies,cmp_id',
            'owner_name' => $isUpdate ? 'sometimes|string|min:2|max:100' : 'required|string|min:2|max:100',
            'company_type' => $isUpdate ? 'sometimes|string|in:Dealer,Architect,Mason,Contractor,Supplier,Other' : 'required|string|in:Dealer,Architect,Mason,Contractor,Supplier,Other',
            'phone' => $isUpdate ? 'sometimes|string|min:8|max:15' : 'required|string|min:8|max:15',
            'alternate_phone' => 'nullable|string|min:8|max:15',
            'address' => 'nullable|string|min:2|max:255',
            'email' => 'nullable|email|max:255',
            'gst_number' => 'nullable|string|min:5|max:150',
            'city' => 'nullable|string|min:2|max:255',
            'state' => 'nullable|string|min:2|max:255',
            'zone' => [
                Rule::requiredIf(fn () =>
                    !$this->boolean('is_prospective') &&
                    UserZone::isZoneRequiredForState($this->input('state'))
                ),
                'nullable',
                'string',
                'max:100',
                function ($attribute, $value, $fail) {
                    if ($this->boolean('is_prospective') && blank($value)) {
                        return;
                    }
                    $state = $this->input('state');
                    $allowedZones = UserZone::getZonesForState($state);
                    if ($allowedZones !== null && !blank($value)) {
                        if (!in_array($value, $allowedZones, true)) {
                            $fail("The selected {$attribute} is invalid for {$state}. Allowed options: " . implode(', ', $allowedZones) . '.');
                        }
                    }
                },
            ],
            'pincode' => 'nullable|string|min:6|max:6',
            'is_prospective' => 'nullable|boolean',
        ];

        $bulkPayload = $this->input();
        $isBulkRequest = is_array($bulkPayload) && array_is_list($bulkPayload) && !empty($bulkPayload);
        $hasNestedCompanies = is_array($bulkPayload) && array_key_exists('companies', $bulkPayload) && is_array($bulkPayload['companies']);

        if ($isBulkRequest) {
            return [
                '*.cmp_id' => $isUpdate
                    ? 'sometimes|nullable|string|max:50|unique:companies,cmp_id,' . $companyId
                    : 'sometimes|nullable|string|max:50|unique:companies,cmp_id',
                '*.owner_name' => $isUpdate ? 'sometimes|string|min:2|max:100' : 'required|string|min:2|max:100',
                '*.company_type' => $isUpdate ? 'sometimes|string|in:Dealer,Architect,Mason,Contractor,Supplier,Other' : 'required|string|in:Dealer,Architect,Mason,Contractor,Supplier,Other',
                '*.phone' => $isUpdate ? 'sometimes|string|min:8|max:15' : 'required|string|min:8|max:15',
                '*.alternate_phone' => 'nullable|string|min:8|max:15',
                '*.address' => 'nullable|string|min:2|max:255',
                '*.email' => 'nullable|email|max:255',
                '*.gst_number' => 'nullable|string|min:5|max:150',
                '*.city' => 'nullable|string|min:2|max:255',
                '*.state' => 'nullable|string|min:2|max:255',
                '*.zone' => 'nullable|string|max:100',
                '*.pincode' => 'nullable|string|min:6|max:6',
            ];
        }

        if ($hasNestedCompanies) {
            return array_merge($singleRules, [
                'companies' => 'required|array',
                'companies.*.cmp_id' => $isUpdate
                    ? 'sometimes|nullable|string|max:50|unique:companies,cmp_id,' . $companyId
                    : 'sometimes|nullable|string|max:50|unique:companies,cmp_id',
                'companies.*.owner_name' => $isUpdate ? 'sometimes|string|min:2|max:100' : 'required|string|min:2|max:100',
                'companies.*.company_type' => $isUpdate ? 'sometimes|string|in:Dealer,Architect,Mason,Contractor,Supplier,Other' : 'required|string|in:Dealer,Architect,Mason,Contractor,Supplier,Other',
                'companies.*.phone' => $isUpdate ? 'sometimes|string|min:8|max:15' : 'required|string|min:8|max:15',
                'companies.*.alternate_phone' => 'nullable|string|min:8|max:15',
                'companies.*.address' => 'nullable|string|min:2|max:255',
                'companies.*.email' => 'nullable|email|max:255',
                'companies.*.gst_number' => 'nullable|string|min:5|max:150',
                'companies.*.city' => 'nullable|string|min:2|max:255',
                'companies.*.state' => 'nullable|string|min:2|max:255',
                'companies.*.zone' => 'nullable|string|max:100',
                'companies.*.pincode' => 'nullable|string|min:6|max:6',
            ]);
        }

        return $singleRules;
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