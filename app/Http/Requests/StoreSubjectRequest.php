<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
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
            'uid' => ['required','string','min:1','max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'studyid.required' => 'The study is required.',
            'uid.required' => 'The UID is required.',
        ];
    }
}
