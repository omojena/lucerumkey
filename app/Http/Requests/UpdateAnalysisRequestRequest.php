<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateAnalysisRequestRequest extends FormRequest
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
            'study_id' => 'sometimes|required|exists:studies,id',
            'studyversion' => 'nullable|integer|min:1',
            'configuration' => 'nullable|string|max:1000',
            'invalid' => 'nullable|boolean',
            'notes' => 'nullable|string|max:1000',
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
            'study_id.required' => 'The study ID is required.',
            'study_id.exists' => 'The selected study does not exist.',
            'studyversion.integer' => 'The study version must be an integer.',
            'studyversion.min' => 'The study version must be at least 1.',
            'configuration.string' => 'The configuration must be a string.',
            'configuration.max' => 'The configuration cannot exceed 1000 characters.',
            'invalid.boolean' => 'The invalid field must be true or false.',
            'notes.string' => 'The notes must be a string.',
            'notes.max' => 'The notes cannot exceed 1000 characters.',
        ];
    }
}
