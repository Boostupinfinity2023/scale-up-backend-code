<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class VisitCommentRequest extends FormRequest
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
    public function rules()
    {
        return [
            'source_type' => 'required|in:lead,visit,calling',
            'parent_id' => 'nullable|exists:lead_comments,id',
            'comment' => 'required|string',
            'followup_date' => 'nullable|date',
            'followup_time' => 'nullable|string|max:8',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'followup_date' => $this->filled('followup_date') ? $this->input('followup_date') : null,
            'followup_time' => $this->filled('followup_time') ? $this->input('followup_time') : null,
        ]);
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
