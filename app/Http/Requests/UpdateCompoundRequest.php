<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateCompoundRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (!Auth::check()) {
            return false;
        }
        
        $user = Auth::user();
        
        // Verifica el rol del usuario (roles numéricos)
        return $user->role == 1 || $user->role == 2 || $user->role == 3 || $user->role == 4;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'min:3',
                Rule::unique('compounds')->where(function ($query) {
                    return $query->where('ownercompany', auth()->user()->company_id)
                                ->where('is_deleted', false)
                                ->where('id', '!=', $this->route('compound'));
                })
            ],
            'description' => 'required|string|max:1000|min:3',
            'compound_class_id' => 'required|exists:compound_classes,id',
            'compound_subclass_id' => 'nullable|exists:compound_subclasses,id',
            'molecular_weight' => 'nullable|numeric|min:0',
            'molecular_formula' => 'nullable|string|max:100',
            'cas_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('compounds')->where(function ($query) {
                    return $query->where('ownercompany', auth()->user()->company_id)
                                ->where('is_deleted', false)
                                ->where('id', '!=', $this->route('compound'));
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
            'name.required' => 'The compound name is required.',
            'name.string' => 'The compound name must be a string.',
            'name.max' => 'The compound name cannot exceed 255 characters.',
            'name.min' => 'The compound name must be at least 3 characters.',
            'name.unique' => 'A compound with this name already exists.',
            'description.required' => 'The compound description is required.',
            'description.string' => 'The compound description must be a string.',
            'description.max' => 'The compound description cannot exceed 1000 characters.',
            'description.min' => 'The compound description must be at least 3 characters.',
            'compound_class_id.required' => 'The compound class is required.',
            'compound_class_id.exists' => 'The selected compound class does not exist.',
            'compound_subclass_id.exists' => 'The selected compound subclass does not exist.',
            'molecular_weight.numeric' => 'The molecular weight must be a number.',
            'molecular_weight.min' => 'The molecular weight must be greater than 0.',
            'molecular_formula.max' => 'The molecular formula cannot exceed 100 characters.',
            'cas_number.max' => 'The CAS number cannot exceed 50 characters.',
            'cas_number.unique' => 'A compound with this CAS number already exists.',
        ];
    }
}
