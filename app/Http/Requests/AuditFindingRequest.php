<?php

namespace App\Http\Requests;

use App\Models\AuditFinding;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuditFindingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(AuditFinding::TYPES))],
            'clause' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
        ];
    }
}
