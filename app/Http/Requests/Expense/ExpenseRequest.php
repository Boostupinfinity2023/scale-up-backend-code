<?php
namespace App\Http\Requests\Expense;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class ExpenseRequest extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        // If update request -> fields become sometimes|...
        $isUpdate = in_array($this->method(), ['PUT','PATCH']);

        return [
            'title'       => $isUpdate ? 'sometimes|string|max:255' : 'required|string|max:255',
            'type'        => 'nullable|string|in:night,meeting,milestone,other',
            'date'        => $isUpdate ? 'sometimes|date'           : 'required|date',
            'time'        => 'nullable|date_format:H:i',

            'price'       => $isUpdate ? 'sometimes|numeric|min:0'  : 'required|numeric|min:0',
            'description' => 'nullable|string',

            'status'      => 'sometimes|in:Recent,Approved,Rejected',

            'attachments'   => 'nullable|array',
            'attachments.*' => 'string'
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
