<?php

namespace App\Http\Requests\Announcement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class StoreAnnouncementRequest extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }


    public function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'type' => 'required|in:scheme,discount,rcp',
            'message' => 'required|string',
            'file' => 'nullable|file|mimes:pdf,jpg,png,docx,xlsx|max:5120',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
            'tagged_users' => 'nullable|array',
            'tagged_users.*' => 'exists:users,id',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
}
