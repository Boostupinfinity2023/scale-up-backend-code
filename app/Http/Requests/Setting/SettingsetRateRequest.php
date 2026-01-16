<?php
namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class SettingsetRateRequest extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        $rules = [
            'chargePerKm' => 'required|numeric|min:0',
            'description' => 'required|string|min:2',
        ];
        
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $rules = [
                'chargePerKm' => 'sometimes|numeric|min:0',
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
