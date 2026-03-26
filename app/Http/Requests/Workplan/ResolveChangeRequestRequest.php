<?php

namespace App\Http\Requests\Workplan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveChangeRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => [
                'required',
                Rule::in(['approved', 'rejected']),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'action' => $this->route('action'),
        ]);
    }
}
