<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAnalysisRequest extends FormRequest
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
        $analysisId = $this->route('analysi');

        return [
            'requestid' => [
                'required',
                'integer',
                Rule::exists('analysis_requests', 'id'),
                Rule::unique('analyses', 'request_id')
                    ->where(function ($query) {
                        return $query->where('is_deleted', false);
                    })
                    ->ignore($analysisId),
            ],
            'state' => ['required', Rule::in(['Draft', 'In Progress', 'Completed', 'Invalid'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'ownercompany' => ['nullable', 'integer', Rule::exists('companies', 'id')],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'requestid.required' => 'The analysis request ID is required.',
            'requestid.integer' => 'The analysis request ID must be an integer.',
            'requestid.exists' => 'The selected analysis request ID does not exist.',
            'requestid.unique' => 'An analysis for this request ID already exists.',
            'state.required' => 'The analysis state is required.',
            'state.in' => 'The selected state is invalid.',
        ];
    }
}
