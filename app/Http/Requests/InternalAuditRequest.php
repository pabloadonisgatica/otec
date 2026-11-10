<?php

namespace App\Http\Requests;

use App\Models\InternalAudit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InternalAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'planned_date' => ['required', 'date'],
            'scope' => ['required', 'string', 'max:255'],
            'audited_area' => ['nullable', 'string', 'max:255'],
            'auditor' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(InternalAudit::STATUSES))],
            'executed_at' => ['nullable', 'date', 'before_or_equal:today', 'required_if:status,done'],
            'conclusion' => ['nullable', 'string', 'max:5000'],
            'report' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'executed_at.required_if' => 'Indica la fecha en que se realizó la auditoría.',
            'executed_at.before_or_equal' => 'La fecha de realización no puede ser futura.',
        ];
    }
}
