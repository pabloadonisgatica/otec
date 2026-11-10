<?php

namespace App\Http\Requests;

use App\Models\ClientProperty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientPropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Los datos de devolución o incidente solo se guardan si corresponden al estado. */
    protected function prepareForValidation(): void
    {
        if ($this->input('status') !== 'returned') {
            $this->merge(['returned_at' => null]);
        }

        if ($this->input('status') !== 'incident') {
            $this->merge(['incident' => null, 'client_notified_at' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'company_id' => ['required', 'exists:companies,id'],
            'execution_id' => ['nullable', 'exists:executions,id'],
            'category' => ['required', Rule::in(array_keys(ClientProperty::CATEGORIES))],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'received_at' => ['required', 'date'],
            'received_condition' => ['nullable', 'string', 'max:2000'],
            'responsible' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(ClientProperty::STATUSES))],
            'returned_at' => ['nullable', 'date', 'after_or_equal:received_at', 'required_if:status,returned'],
            'incident' => ['nullable', 'string', 'max:2000', 'required_if:status,incident'],
            'client_notified_at' => ['nullable', 'date'],
            'observations' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'returned_at.required_if' => 'Indica la fecha de devolución.',
            'returned_at.after_or_equal' => 'La devolución no puede ser anterior a la recepción.',
            'incident.required_if' => 'Describe qué pasó con el bien.',
        ];
    }
}
