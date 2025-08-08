<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $studyId = $this->route('study');

        return [
            'typeid' => ['nullable','integer', Rule::exists('study_types','id')],
            'designid' => ['required','integer', Rule::exists('study_designs','id')],
            'analysistypeid' => ['nullable','array'],
            'brainsigdatatype' => ['nullable','array'],
            'biosignalid' => ['nullable','array'],
            'datatype' => ['nullable','string'],
            'valid' => ['nullable','boolean'],
            'datacollectionf' => ['nullable','string'],
            'studyresultstate' => ['nullable','integer'],
            'version' => ['nullable','integer'],
            'configid' => ['nullable','integer', Rule::exists('study_configs','id')],
            'state' => ['nullable', Rule::in(['Draft','Verification required','Design completed','Data entered','Analysis requested','Verified','Analysis in progress','Analysis completed'])],
            'ownercompany' => ['nullable','integer', Rule::exists('companies','id')],
            'createdby' => ['nullable','integer', Rule::exists('users','id')],
            'name' => [
                'required','string','min:3','max:255',
                Rule::unique('studies','name')->where(fn($q) => $q->where('is_deleted', false))->ignore($studyId)
            ],
            'uid' => [
                'nullable','string','min:3','max:255',
                Rule::unique('studies','uid')->where(fn($q) => $q->where('is_deleted', false))->ignore($studyId)
            ],
            'locked' => ['nullable','boolean'],
            'lockedby' => ['nullable','integer', Rule::exists('users','id')],
            'lockedmoment' => ['nullable','date'],
        ];
    }

    public function messages(): array
    {
        return [
            'designid.required' => 'The design is required.',
            'name.required' => 'The study name is required.',
            'state.in' => 'Invalid state value.',
        ];
    }
}
