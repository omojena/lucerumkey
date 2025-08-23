<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExperimentalConditionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dosageid' => ['required', 'integer', Rule::exists('dosages', 'id')],
            'studyid' => ['required', 'integer', Rule::exists('studies', 'id')],
            'timepointid' => ['required', 'integer', Rule::exists('time_points', 'id')],
            'groupid' => ['required', 'integer', Rule::exists('groups', 'id')],
            'ownercompany' => ['nullable', 'integer', Rule::exists('companies', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'dosageid.required' => 'The dosage ID is required.',
            'studyid.required' => 'The study ID is required.',
            'timepointid.required' => 'The time point ID is required.',
            'groupid.required' => 'The group ID is required.',
        ];
    }
}
