<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateSpecieRequest extends FormRequest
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
        $specieId = $this->route('specie');
        $user = Auth::user();
        
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'min:3',
                'unique:species,name,' . $specieId . ',id,ownercompany,' . $user->company_id . ',is_deleted,0'
            ],
            'description' => 'required|string|max:255|min:3',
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
            'name.required' => 'The species name is required.',
            'name.string' => 'The species name must be a string.',
            'name.max' => 'The species name cannot exceed 255 characters.',
            'name.min' => 'The species name must be at least 3 characters.',
            'name.unique' => 'A species with this name already exists.',
            'description.required' => 'The species description is required.',
            'description.string' => 'The species description must be a string.',
            'description.max' => 'The species description cannot exceed 255 characters.',
            'description.min' => 'The species description must be at least 3 characters.',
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
            'name' => 'species name',
            'description' => 'species description',
        ];
    }
}
