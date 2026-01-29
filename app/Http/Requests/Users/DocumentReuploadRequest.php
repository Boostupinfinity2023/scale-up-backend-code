<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Traits\ApiResponse;

class DocumentReuploadRequest extends FormRequest
{
    use ApiResponse;
    
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'document_type' => 'required|string|in:adharcard,pancard,bank_passbook,driving_license',
            'file' => 'required|file|mimes:txt,doc,docx,pdf,jpg,jpeg,png|max:5120', // 5MB
        ];
    }
    
    public function messages()
    {
        return [
            'document_type.required' => 'Document type is required',
            'document_type.in' => 'Invalid document type. Must be one of: adharcard, pancard, bank_passbook, driving_license',
    
            'file.required' => 'File is required',
            'file.mimes' => 'Allowed file types: TXT, DOC, DOCX, PDF, JPG, JPEG, PNG',
            'file.max' => 'File size must not exceed 5MB',
        ];
    }

    
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }
    
}