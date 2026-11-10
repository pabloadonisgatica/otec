<?php

namespace App\Http\Requests;

use App\Models\ManagementReview;
use Illuminate\Foundation\Http\FormRequest;

class ManagementReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Se descartan las filas de acciones vacías. */
    protected function prepareForValidation(): void
    {
        $actions = collect($this->input('actions', []))
            ->filter(fn ($row) => is_array($row) && trim((string) ($row['action'] ?? '')) !== '')
            ->values()
            ->all();

        $this->merge(['actions' => $actions]);
    }

    public function rules(): array
    {
        $rules = [
            'review_date' => ['required', 'date'],
            'period_from' => ['required', 'date'],
            'period_to' => ['required', 'date', 'after_or_equal:period_from'],
            'attendees' => ['required', 'string', 'max:2000'],
            'actions' => ['array', 'max:50'],
            'actions.*.action' => ['required', 'string', 'max:1000'],
            'actions.*.responsible' => ['nullable', 'string', 'max:255'],
            'actions.*.due_date' => ['nullable', 'date'],
        ];

        foreach (array_keys(ManagementReview::INPUTS) as $key) {
            $rules["inputs.{$key}"] = ['nullable', 'string', 'max:5000'];
        }

        foreach (array_keys(ManagementReview::OUTPUTS) as $key) {
            $rules["outputs.{$key}"] = ['nullable', 'string', 'max:5000'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'period_to.after_or_equal' => 'El período termina antes de empezar.',
            'attendees.required' => 'Indica quiénes participaron en la revisión.',
        ];
    }
}
