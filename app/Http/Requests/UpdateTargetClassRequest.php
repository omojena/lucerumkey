<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTargetClassRequest extends FormRequest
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
        $targetClassId = $this->route('targetclass');
        
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'min:1',
                Rule::unique('target_classes', 'name')->where(function ($query) {
                    return $query->where('is_deleted', false);
                })->ignore($targetClassId)
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000'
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
            'name.required' => 'The target class name is required.',
            'name.string' => 'The target class name must be a string.',
            'name.max' => 'The target class name may not be greater than 255 characters.',
            'name.min' => 'The target class name must be at least 1 character.',
            'name.unique' => 'A target class with this name already exists.',
            'description.string' => 'The description must be a string.',
            'description.max' => 'The description may not be greater than 1000 characters.',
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
            'name' => 'target class name',
            'description' => 'description',
        ];
    }
}
