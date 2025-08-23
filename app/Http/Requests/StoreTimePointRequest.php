<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTimePointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'studyid' => ['required', 'integer', Rule::exists('studies', 'id')],
            'ownercompany' => ['nullable', 'integer', Rule::exists('companies', 'id')],
            'name' => [
                'required', 'string', 'min:1', 'max:255',
                Rule::unique('time_points')->where(function ($query) {
                    return $query->where('study_id', $this->input('studyid'))->where('is_deleted', false);
                }),
            ],
            'index' => [
                'nullable', 'integer',
                Rule::unique('time_points')->where(function ($query) {
                    return $query->where('study_id', $this->input('studyid'))->where('is_deleted', false);
                }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The name is required.',
            'name.unique' => 'The name must be unique for this study.',
            'index.unique' => 'The index must be unique for this study.',
        ];
    }
}
