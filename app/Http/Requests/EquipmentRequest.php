<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['requires_calibration' => $this->boolean('requires_calibration')]);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('equipment', 'code')->ignore($this->route('equipment'))],
            'name' => ['required', 'string', 'max:255'],
            'brand_model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'responsible' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(Equipment::STATUSES))],
            'requires_calibration' => ['boolean'],
            'calibration_frequency_months' => ['nullable', 'integer', 'min:1', 'max:120', 'required_if:requires_calibration,true'],
            'last_calibration_at' => ['nullable', 'date', 'before_or_equal:today'],
            'next_calibration_at' => ['nullable', 'date'],
            'certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'observations' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'Ya existe un equipo con ese código.',
            'calibration_frequency_months.required_if' => 'Indica cada cuántos meses se calibra.',
            'last_calibration_at.before_or_equal' => 'La última calibración no puede ser una fecha futura.',
        ];
    }
}
