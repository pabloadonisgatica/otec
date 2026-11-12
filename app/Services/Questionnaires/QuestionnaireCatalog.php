<?php

namespace App\Services\Questionnaires;

use App\Enums\QuestionnaireType;
use App\Models\Questionnaire;
use App\Models\SurveyTemplate;
use Illuminate\Support\Collection;

/**
 * Opciones del selector de "Nueva encuesta": encuesta en blanco, instrumentos
 * cerrados, cada plantilla de satisfacción y las encuestas libres guardadas
 * como plantilla. Pensado para crecer a muchas opciones (se busca y filtra).
 */
class QuestionnaireCatalog
{
    public const GROUPS = [
        'start' => 'Desde cero',
        'satisfaction' => 'Satisfacción',
        'instrument' => 'Instrumentos',
        'saved' => 'Mis plantillas',
    ];

    public function options(): Collection
    {
        $options = collect([
            $this->option('custom', 'start', QuestionnaireType::Custom, QuestionnaireType::Custom->label(), QuestionnaireType::Custom->description(), 'En blanco'),
        ]);

        // Una opción por plantilla de satisfacción activa (Configuración).
        $templates = SurveyTemplate::where('active', true)->orderBy('name')->get(['id', 'name']);

        if ($templates->isEmpty()) {
            $options->push($this->option('satisfaction', 'satisfaction', QuestionnaireType::Satisfaction,
                QuestionnaireType::Satisfaction->label(), QuestionnaireType::Satisfaction->description(), 'Satisfacción'));
        }

        foreach ($templates as $template) {
            $options->push($this->option('satisfaction-' . $template->id, 'satisfaction', QuestionnaireType::Satisfaction,
                $template->name,
                'Encuesta de satisfacción de un relator, con las preguntas de esta plantilla. Anónima.',
                'Satisfacción',
                ['survey_template_id' => $template->id]));
        }

        foreach ([QuestionnaireType::ClientSatisfaction, QuestionnaireType::GroupEvaluation, QuestionnaireType::Leadership] as $type) {
            $options->push($this->option($type->value, 'instrument', $type, $type->label(), $type->description(), 'Instrumento'));
        }

        // Encuestas libres guardadas como plantilla.
        Questionnaire::query()
            ->where('is_template', true)
            ->where('type', QuestionnaireType::Custom->value)
            ->withCount('questions')
            ->orderBy('name')
            ->get(['id', 'name', 'description'])
            ->each(fn ($questionnaire) => $options->push($this->option(
                'saved-' . $questionnaire->id, 'saved', QuestionnaireType::Custom,
                $questionnaire->name,
                trim($questionnaire->questions_count . ($questionnaire->questions_count === 1 ? ' pregunta' : ' preguntas')
                    . ($questionnaire->description ? ' · ' . $questionnaire->description : '')),
                'Plantilla',
                ['from_template_id' => $questionnaire->id]
            )));

        return $options;
    }

    private function option(string $key, string $group, QuestionnaireType $type, string $title, string $description, string $badge, array $extra = []): array
    {
        return [
            'key' => $key,
            'group' => $group,
            'type' => $type->value,
            'title' => $title,
            'description' => $description,
            'badge' => $badge,
            'survey_template_id' => $extra['survey_template_id'] ?? null,
            'from_template_id' => $extra['from_template_id'] ?? null,
        ];
    }
}
