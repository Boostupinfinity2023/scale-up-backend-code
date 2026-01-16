<?php
namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class settingRoles extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        $rules = [
            'description' => 'required|string|min:1',
            'role_name' => 'required|min:1|unique:usr_roles,role_name'
        ];
        
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $rules = [
                'role_name' => 'sometimes|string|min:1|unique:usr_roles,role_name',
                'description' => 'sometimes|string|min:2',
            ];
        }
        return $rules;
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
