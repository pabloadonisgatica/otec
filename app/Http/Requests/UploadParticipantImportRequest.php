<?php

namespace App\Http\Requests;

use App\Models\Execution;
use Illuminate\Foundation\Http\FormRequest;

class UploadParticipantImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Nómina de una ejecución: la empresa es siempre la de la ejecución. */
    protected function prepareForValidation(): void
    {
        if ($this->filled('execution_id') && ($execution = Execution::find($this->input('execution_id')))) {
            $this->merge(['company_id' => $execution->company_id]);
        }
    }

    public function rules(): array
    {
        return [
            'execution_id' => ['nullable', 'exists:executions,id'],
            'company_id' => ['required', 'exists:companies,id'],
            'file' => ['required', 'file', 'max:5120', 'mimes:xlsx,xls,csv,txt'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'El archivo debe ser Excel (.xlsx o .xls) o CSV.',
            'file.max' => 'El archivo no puede pesar más de 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'company_id' => 'empresa',
            'execution_id' => 'ejecución',
            'file' => 'archivo',
        ];
    }
}
