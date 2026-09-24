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
            'rates' => 'required|array|min:1',
            'rates.*.state' => 'required|string',
            'rates.*.role_id' => 'required|integer',
            'rates.*.chargePerKm' => 'required|numeric|min:0',
            'rates.*.description' => 'sometimes|string',
        ];
        
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $rules = [
                'rates' => 'required|array|min:1',
                'rates.*.state' => 'required|string',
                'rates.*.role_id' => 'required|integer',
                'rates.*.chargePerKm' => 'required|numeric|min:0',
                'rates.*.description' => 'sometimes|string',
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
