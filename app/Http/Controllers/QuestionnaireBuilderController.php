<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuestionnaireQuestionsRequest;
use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Services\Questionnaires\QuestionnaireBuilder;

/**
 * Constructor de secciones y preguntas (solo encuestas libres).
 */
class QuestionnaireBuilderController extends Controller
{
    public function __construct(private QuestionnaireBuilder $builder)
    {
    }

    public function edit(Questionnaire $questionnaire)
    {
        abort_unless($questionnaire->hasBuilder(), 404);

        return view('questionnaires.builder', [
            'questionnaire' => $questionnaire,
            'sections' => old('sections', $this->builder->toForm($questionnaire)),
            'types' => QuestionnaireQuestion::TYPES,
            'choiceTypes' => QuestionnaireQuestion::CHOICE_TYPES,
            'scaleRanges' => QuestionnaireQuestion::SCALE_RANGES,
            'responsesCount' => $questionnaire->responses()->count(),
            'breadcrumbs' => [
                ['label' => 'Encuestas', 'url' => route('questionnaires.index')],
                ['label' => $questionnaire->name],
            ],
        ]);
    }

    public function update(QuestionnaireQuestionsRequest $request, Questionnaire $questionnaire)
    {
        abort_unless($questionnaire->hasBuilder(), 404);

        $this->builder->sync($questionnaire, $request->sections());

        if ($questionnaire->canBeTemplate() && $request->has('is_template')) {
            $questionnaire->update(['is_template' => $request->boolean('is_template')]);
        }

        // Fin del asistente: a Compartir (link y QR).
        if ($request->boolean('finish')) {
            return redirect()
                ->route('questionnaires.share', $questionnaire)
                ->with('success', $questionnaire->is_template
                    ? 'Encuesta lista y guardada como plantilla. Comparte el link o el QR.'
                    : 'Encuesta lista. Comparte el link o el QR.');
        }

        return redirect()
            ->route('questionnaires.builder.edit', $request->boolean('nuevo') ? [$questionnaire, 'nuevo' => 1] : $questionnaire)
            ->with('success', 'Preguntas guardadas.');
    }
}
