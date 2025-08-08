<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudyDesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('studydesign');
        return [
            'name' => ['required','string','min:3','max:255', Rule::unique('study_designs','name')->where(fn($q)=>$q->where('is_deleted', false))->ignore($id)],
            'ownercompany' => ['nullable','integer', Rule::exists('companies','id')],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The name is required.',
            'name.unique' => 'The name has already been taken.',
        ];
    }
}
