<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $subjectId = $this->route('subject');

        return [
            'studyid' => ['required','integer', Rule::exists('studies','id')],
            'speciesid' => ['required','integer', Rule::exists('species','id')],
            'strainid' => ['required','integer', Rule::exists('strains','id')],
            'groupid' => ['required','integer', Rule::exists('groups','id')],
            'geneticmodtype' => ['required','integer'],
            'sex' => ['required','in:M,F,O'],
            'age' => ['required','integer','min:1'],
            'ageunit' => ['nullable','in:Y,M,W,D'],
            'acclimationlengthUnit' => ['nullable','in:W,D'],
            'acclimationlength' => ['nullable','integer'],
            'clinicalstatus' => ['nullable','string','min:4'],
            'ownercompany' => ['nullable','integer', Rule::exists('companies','id')],
            'uid' => [
                'nullable','string','min:1','max:255',
                Rule::unique('subjects','uid')->where(fn($q) => $q->where('study_id', $this->input('studyid'))->where('is_deleted', false))->ignore($subjectId)
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'studyid.required' => 'The study is required.',
        ];
    }
}
