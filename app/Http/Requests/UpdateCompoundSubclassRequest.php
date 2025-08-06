<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompoundSubclassRequest extends FormRequest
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
                Rule::unique('compound_subclasses')->where(function ($query) {
                    return $query->where('ownercompany', auth()->user()->company_id)
                                ->where('is_deleted', false)
                                ->where('id', '!=', $this->route('compoundsubclass'));
                })
            ],
            'description' => 'nullable|string|max:1000',
            'compoundclass_id' => 'nullable|integer|exists:compound_classes,id'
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
            'name.required' => 'The compound subclass name is required.',
            'name.string' => 'The compound subclass name must be a string.',
            'name.max' => 'The compound subclass name may not be greater than 255 characters.',
            'name.min' => 'The compound subclass name must be at least 1 character.',
            'name.unique' => 'A compound subclass with this name already exists in your company.',
            'description.string' => 'The description must be a string.',
            'description.max' => 'The description may not be greater than 1000 characters.',
            'compoundclass_id.integer' => 'The compound class ID must be an integer.',
            'compoundclass_id.exists' => 'The selected compound class does not exist.'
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
            'name' => 'compound subclass name',
            'description' => 'description',
            'compoundclass_id' => 'compound class'
        ];
    }
}
