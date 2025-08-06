<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStrainRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $strainId = $this->route('strain');
        
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'min:1',
                Rule::unique('strains', 'name')->where(function ($query) {
                    return $query->where('is_deleted', false);
                })->ignore($strainId)
            ],
            'specie_id' => [
                'nullable',
                'integer',
                Rule::exists('species', 'id')->where(function ($query) {
                    return $query->where('is_deleted', false);
                })
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'name.required' => 'The strain name is required.',
            'name.string' => 'The strain name must be a string.',
            'name.max' => 'The strain name may not be greater than 255 characters.',
            'name.min' => 'The strain name must be at least 1 character.',
            'name.unique' => 'A strain with this name already exists.',
            'specie_id.integer' => 'The specie ID must be an integer.',
            'specie_id.exists' => 'The selected specie does not exist.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array
     */
    public function attributes(): array
    {
        return [
            'name' => 'strain name',
            'specie_id' => 'specie',
        ];
    }
}
