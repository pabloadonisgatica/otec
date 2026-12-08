<?php

namespace App\Http\Requests;

use App\Enums\QuestionnaireType;
use App\Models\Execution;
use App\Models\Questionnaire;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class QuestionnaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $questionnaire = $this->route('questionnaire');
        $creating = ! $questionnaire;

        // Encuesta de satisfacción: el relator se escribe a mano (al crear y mientras no
        // haya respuestas) solo si no está asociada a una ejecución; si lo está, se
        // evalúa a los relatores de la ejecución.
        $manualInstructor = (bool) $questionnaire?->hasManualInstructor();

        $instructorRule = match (true) {
            $this->input('association') === 'execution' && ! $manualInstructor => 'nullable',
            $creating => 'required_if:type,' . QuestionnaireType::Satisfaction->value,
            $questionnaire->type === QuestionnaireType::Satisfaction && ! $questionnaire->responses()->exists() => 'required',
            default => 'nullable',
        };

        return [
            // El tipo se elige al crear y no cambia después.
            'type' => [$creating ? 'required' : 'prohibited', Rule::enum(QuestionnaireType::class)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
            'from_template_id' => $creating
                ? ['nullable', Rule::exists('questionnaires', 'id')->where('is_template', true)->where('type', QuestionnaireType::Custom->value)->whereNull('deleted_at')]
                : ['prohibited'],
            'closes_at' => ['nullable', 'date'],

            'association' => ['required', Rule::in(['none', 'company', 'execution'])],
            'company_id' => ['nullable', 'required_if:association,company', 'exists:companies,id'],
            'execution_id' => ['nullable', 'required_if:association,execution', 'exists:executions,id'],

            'respondent_fields' => ['nullable', 'array:' . implode(',', array_keys(Questionnaire::RESPONDENT_FIELDS))],
            'respondent_fields.*' => ['nullable', Rule::in(['', 'optional', 'required'])],

            'survey_template_id' => $creating
                ? ['nullable', 'required_if:type,' . QuestionnaireType::Satisfaction->value, 'exists:survey_templates,id']
                : ['prohibited'],
            'instructor_name' => ['nullable', $instructorRule, 'string', 'max:150'],

            'banner' => ['nullable', 'image', 'max:2048'],
            'remove_banner' => ['boolean'],
        ];
    }

    /** Satisfacción asociada a una ejecución: la ejecución debe tener relatores a quienes evaluar. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $questionnaire = $this->route('questionnaire');
                $type = $questionnaire?->type?->value ?? $this->input('type');

                // Con respuestas, o con relator escrito a mano, no se cambia a quién evalúa.
                if ($questionnaire?->responses()->exists()
                    || $questionnaire?->hasManualInstructor()
                    || $type !== QuestionnaireType::Satisfaction->value
                    || $this->input('association') !== 'execution'
                    || ! $this->filled('execution_id')
                    || $validator->errors()->has('execution_id')) {
                    return;
                }

                $hasInstructors = Execution::whereKey($this->input('execution_id'))
                    ->whereHas('instructors')
                    ->exists();

                if (! $hasInstructors) {
                    $validator->errors()->add(
                        'execution_id',
                        'La ejecución no tiene relatores asignados. Asigna al menos un relator antes de crear la encuesta de satisfacción.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'company_id.required_if' => 'Selecciona la empresa.',
            'execution_id.required_if' => 'Selecciona la ejecución.',
            'survey_template_id.required_if' => 'Elige la plantilla de satisfacción.',
            'instructor_name.required_if' => 'Escribe el nombre del relator.',
            'instructor_name.required' => 'Escribe el nombre del relator.',
            'from_template_id.exists' => 'La plantilla elegida ya no está disponible.',
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'tipo',
            'name' => 'nombre',
            'description' => 'descripción',
            'closes_at' => 'fecha de cierre',
            'banner' => 'banner',
            'survey_template_id' => 'plantilla de satisfacción',
            'instructor_name' => 'nombre del relator',
        ];
    }
}
