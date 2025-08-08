<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudyTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('studytype');
        return [
            'name' => ['required','string','min:3','max:255', Rule::unique('study_types','name')->where(fn($q)=>$q->where('is_deleted', false))->ignore($id)],
            'target_activity' => ['nullable','string'],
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
