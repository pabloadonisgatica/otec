<?php

namespace App\Http\Requests;

use App\Support\Rut;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear y editar participantes. El RUT es opcional (hay clientes que no lo
 * entregan); si viene, se guarda con formato 12.345.678-9 y debe ser único.
 */
class ParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rut = trim((string) $this->input('rut'));

        $this->merge([
            'rut' => $rut === '' ? null : (Rut::isValid($rut) ? Rut::format($rut) : $rut),
            'position' => trim((string) $this->input('position')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'rut' => [
                'nullable',
                'string',
                'max:12',
                Rule::unique('participants', 'rut')->ignore($this->route('participant')),
            ],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:150'],
            'company_id' => ['required', 'exists:companies,id'],
            'status' => ['required', 'in:activo,inactivo'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'rut.unique' => 'Ya existe un participante con este RUT.',
        ];
    }

    public function attributes(): array
    {
        return [
            'position' => 'cargo',
        ];
    }
}
