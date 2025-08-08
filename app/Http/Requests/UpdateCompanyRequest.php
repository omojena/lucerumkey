<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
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
        $companyId = $this->route('company');
        
        return [
            'companyname' => [
                'required',
                'string',
                'max:255',
                Rule::unique('companies', 'companyname')->where(function ($query) {
                    return $query->where('is_deleted', false);
                })->ignore($companyId)
            ],
            'countryoforigin' => 'required|string|max:255',
            'address' => 'required|string|max:500',
            'registeringcode' => [
                'required',
                'string',
                'max:255',
                Rule::unique('companies', 'registeringcode')->where(function ($query) {
                    return $query->where('is_deleted', false);
                })->ignore($companyId)
            ],
            'codecreationdate' => 'nullable|date',
            'expirydate' => 'nullable|date|after:codecreationdate',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'companyname.required' => 'The company name is required.',
            'companyname.unique' => 'A company with this name already exists.',
            'countryoforigin.required' => 'The country of origin is required.',
            'address.required' => 'The address is required.',
            'registeringcode.required' => 'The registering code is required.',
            'registeringcode.unique' => 'A company with this registering code already exists.',
            'expirydate.after' => 'The expiry date must be after the code creation date.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'companyname' => 'company name',
            'countryoforigin' => 'country of origin',
            'registeringcode' => 'registering code',
            'codecreationdate' => 'code creation date',
            'expirydate' => 'expiry date',
        ];
    }
}
