<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompoundClassRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'min:1',
                Rule::unique('compound_classes')->where(function ($query) {
                    return $query->where('ownercompany', auth()->user()->company_id)
                                ->where('is_deleted', false)
                                ->where('id', '!=', $this->route('compoundclass'));
                })
            ],
            'description' => 'nullable|string|max:1000'
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'name.required' => 'The compound class name is required.',
            'name.string' => 'The compound class name must be a string.',
            'name.max' => 'The compound class name may not be greater than 255 characters.',
            'name.min' => 'The compound class name must be at least 1 character.',
            'name.unique' => 'A compound class with this name already exists in your company.',
            'description.string' => 'The description must be a string.',
            'description.max' => 'The description may not be greater than 1000 characters.'
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array
     */
    public function attributes()
    {
        return [
            'name' => 'compound class name',
            'description' => 'description'
        ];
    }
}
