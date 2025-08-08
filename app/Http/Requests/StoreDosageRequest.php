<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDosageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'studyid' => ['required','integer', Rule::exists('studies','id')],
            'routeid' => ['required','integer', Rule::exists('dose_routes','id')],
            'compoundid' => ['required','integer', Rule::exists('compounds','id')],
            'ownercompany' => ['nullable','integer', Rule::exists('companies','id')],
            'level' => ['nullable','integer','min:0'],
            'levelunit' => ['nullable','integer'],
            'name' => [
                'required','string','min:1','max:255',
                Rule::unique('dosages','name')->where(fn($q)=>$q->where('study_id', $this->input('studyid'))->where('is_deleted', false)),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The name is required.',
        ];
    }
}
