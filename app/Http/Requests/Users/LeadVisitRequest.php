<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use App\Traits\ApiResponse;

class LeadVisitRequest extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

   public function rules(): array
    {
        return [

            // Customer Details
            "user_id" => "required|integer",
            'visit_type' => 'required|string|in:visit,Re-Visit',
            'reference_type' => 'required|string|in:Dealer,Architect,Mason,lead',
            'reference_id' => 'required|integer',
            'location' => 'required|string',
            'assign_dealer' => [
                'nullable',
                'integer',
                'required_if:reference_type,lead',
            ],
            'followup_date_from' => 'required|date',
            'followup_date_to' => 'required|date',
            'time' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'status' => 'required|integer',
            'priority' => 'nullable|string',
            'remarks' => 'nullable|string',

            'requirement' => [
                'nullable',
                'array',
                'required_if:reference_type,lead',
            ],

            'requirement.*.quantity' => [
                'nullable',
                'string',
                'max:100',
                'required_if:reference_type,lead',
            ],

            'requirement.*.quantity_type' => [
                'nullable',
                'string',
                'max:50',
                'required_if:reference_type,lead',
            ],
        ];
    }

    private function singleVisitRules(): array
    {
        return [
            'user_id'            => 'sometimes|integer',
            'reference_type'     => 'sometimes|in:lead,company,task',
            'followup_type'      => 'sometimes|in:visit,follow up',
            'reference_id'       => 'sometimes|integer',
            'visit_mode'         => 'sometimes|in:online,visit',
            'purpose'            => 'sometimes|string|max:255',
            'location'           => 'sometimes|string|max:255',
            'priority'           => 'sometimes|in:low,medium,high,normal',
            'followup_date_from' => 'sometimes|date|date_format:Y-m-d',
            'followup_date_to'   => 'sometimes|date|date_format:Y-m-d|after_or_equal:followup_date_from',
            'time'               => 'sometimes',
            'status'             => 'sometimes',

            'requirement'                       => 'sometimes|array',
            'requirement.*.id'                  => 'sometimes|integer',
            'requirement.*.requirement'         => 'sometimes|string|max:255',
            'requirement.*.quantity'            => 'sometimes|string|max:100',
            'requirement.*.quantity_type'       => 'sometimes|string|max:50',
            'requirement.*.source_type'         => 'sometimes|string|max:50',
            'requirement.*.source_id'           => 'sometimes|integer',
        ];
    }

    private function multipleVisitRules(): array
    {
        return [
            '*.user_id'            => 'required|integer',
            '*.reference_type'     => 'required|in:lead,company,task',
            '*.followup_type'     =>  'required|in:visit,follow up',
            '*.reference_id'       => 'required|integer',
            '*.visit_mode'         => 'required|in:online,visit',
            '*.purpose'            => 'required|string|max:255',
            '*.location'           => 'required|string|max:255',
            '*.priority'           => 'required|in:low,medium,high,normal',
            '*.followup_date_from' => 'required|date|date_format:Y-m-d',
            '*.followup_date_to'   => 'required|date|date_format:Y-m-d|after_or_equal:followup_date_from',
            '*.time'               => 'required',
            '*.status'             => 'required',

            '*.requirement'                       => 'sometimes|array',
            '*.requirement.*.requirement'         => 'required_with:*.requirement|string|max:255',
            '*.requirement.*.quantity'            => 'required_with:*.requirement|string|max:100',
            '*.requirement.*.quantity_type'       => 'required_with:*.requirement|string|max:50',
            '*.requirement.*.source_type'         => 'required_with:*.requirement|string|max:50',
            '*.requirement.*.source_id'           => 'required_with:*.requirement|integer',
        ];
    }

    private function validateId($id): void
    {
        if (!DB::table('visit_schedules')->where('id', $id)->exists()) {
            throw new HttpResponseException(
                $this->validationErrorResponse([
                    'id' => ['Invalid or not found']
                ])
            );
        }
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->validationErrorResponse($validator->errors())
        );
    }

    public function messages(): array
    {
        return [
            '*.user_id.required'            => 'User is required.',
            '*.user_id.integer'             => 'User must be a valid ID.',

            '*.reference_type.required'     => 'Reference type is required.',
            '*.reference_type.in'           => 'Reference type must be lead, deal, or task.',
            
            '*.followup_type.required'     => 'visit type is required.',
            '*.followup_type.in'           => 'Type must be visit, follow up.',

            '*.reference_id.required'       => 'Reference ID is required.',
            '*.reference_id.integer'        => 'Reference ID must be a number.',

            '*.visit_mode.required'         => 'Visit mode is required.',
            '*.visit_mode.in'               => 'Visit mode must be online or visit.',

            '*.purpose.required'            => 'Purpose is required.',
            '*.purpose.max'                 => 'Purpose may not exceed 255 characters.',

            '*.location.required'           => 'Location is required.',

            '*.priority.required'           => 'Priority is required.',
            '*.priority.in'                 => 'Priority must be low, medium, or high.',

            '*.followup_date_from.required' => 'Follow-up start date is required.',
            '*.followup_date_to.required'   => 'Follow-up end date is required.',
            '*.followup_date_to.after_or_equal'
                                            => 'Follow-up end date must be after or equal to start date.',

            '*.time.required'               => 'Time is required.',

            '*.status.required'             => 'Status is required.',
            '*.status.in'                   => 'Status must be pending, completed, or cancelled.',

            '*.requirement.*.requirement.required'
                                            => 'Requirement name is required.',
            '*.requirement.*.quantity.required'
                                            => 'Quantity is required.',
            '*.requirement.*.quantity_type.required'
                                            => 'Quantity type is required.',
            '*.requirement.*.source_type.required'
                                            => 'Source type is required.',
            '*.requirement.*.source_id.required'
                                            => 'Source id is required.',
        ];
    }

    public function attributes(): array
    {
        return [
            '*.user_id'                     => 'user',
            '*.reference_type'              => 'reference type',
            '*.reference_id'                => 'reference ID',
            '*.visit_mode'                  => 'visit mode',
            '*.purpose'                     => 'purpose',
            '*.location'                    => 'location',
            '*.priority'                    => 'priority',
            '*.followup_date_from'          => 'follow-up start date',
            '*.followup_date_to'            => 'follow-up end date',
            '*.time'                        => 'time',
            '*.status'                      => 'status',
            '*.requirement'                 => 'requirement',
            '*.requirement.*.requirement'   => 'requirement name',
            '*.requirement.*.quantity'      => 'quantity',
            '*.requirement.*.quantity_type' => 'quantity type',
        ];
    }
}
