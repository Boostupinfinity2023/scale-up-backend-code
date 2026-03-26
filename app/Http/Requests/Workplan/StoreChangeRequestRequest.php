<?php

namespace App\Http\Requests\Workplan;

use Illuminate\Foundation\Http\FormRequest;

class StoreChangeRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_state' => ['required', 'string', 'max:100'],
            'new_city'  => ['required', 'string', 'max:100'],
            'new_date'  => ['nullable', 'date', 'date_format:Y-m-d'],
            'reason'    => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'new_state.required' => 'New state is required.',
            'new_city.required'  => 'New city is required.',
            'new_date.date'      => 'New date must be a valid date.',
        ];
    }
}
