<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDoseRouteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required','string','min:1','max:255', Rule::unique('dose_routes','name')->where(fn($q)=>$q->where('is_deleted', false))],
            'ownercompany' => ['nullable','integer', Rule::exists('companies','id')],
        ];
    }
}
