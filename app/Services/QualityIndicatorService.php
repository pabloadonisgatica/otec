<?php

namespace App\Services;

use App\Enums\QuestionnaireType;
use App\Models\Attendance;
use App\Models\ClientProperty;
use App\Models\Diploma;
use App\Models\Equipment;
use App\Models\Execution;
use App\Models\ExecutionSurveyAnswer;
use App\Models\InternalAudit;
use App\Models\NonConformity;
use App\Models\ProviderEvaluation;
use App\Models\QuestionnaireResponse;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * NCH 2728 — 5.4 Panel de Indicadores y 8.0 Indicadores de Seguimiento y
 * Medición / Análisis de Datos. Todo se calcula con los datos que ya existen
 * en la plataforma; no hay que ingresar nada aparte.
 *
 * Las ejecuciones del período son las que parten entre las dos fechas.
 */
class QualityIndicatorService
{
    public const NC_SOURCES = [
        'internal_audit' => 'Auditoría interna',
        'external_audit' => 'Auditoría externa',
        'complaint' => 'Reclamo',
        'survey' => 'Encuesta',
        'other' => 'Otra',
        null => 'Sin origen',
    ];

    public function build(CarbonInterface $from, CarbonInterface $to): array
    {
        $executions = $this->executions($from, $to);
        $rows = $executions->map(fn (Execution $execution) => $this->executionRow($execution));

        return [
            'groups' => [
                'Capacitación' => $this->training($executions, $rows, $from, $to),
                'Satisfacción' => $this->satisfaction($rows, $from, $to),
                'Sistema de calidad' => $this->quality($from, $to),
            ],
            'executions' => $rows->values()->all(),
            'nonConformities' => $this->nonConformitiesBySource($from, $to),
        ];
    }

    private function executions(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Execution::query()
            ->whereBetween('start_date', [$from->toDateString(), $to->toDateString()])
            ->with(['company:id,name', 'course:id,min_grade', 'evaluations', 'executionSurvey', 'satisfactionQuestionnaires.responses.answers'])
            ->withCount('participants')
            ->orderBy('start_date')
            ->get();
    }

    /** Una fila del análisis por ejecución. */
    private function executionRow(Execution $execution): array
    {
        $attendance = Attendance::query()
            ->whereIn('execution_session_id', $execution->sessions()->select('id'))
            ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN present THEN 1 ELSE 0 END) AS present')
            ->first();

        $graded = $execution->evaluations->whereNotNull('final_grade')->count();
        $approved = $graded ? $execution->approvedParticipantIds()->count() : 0;

        // Encuesta antigua por ejecución + encuestas de satisfacción del módulo de encuestas.
        $questionnaireResponses = $execution->satisfactionQuestionnaires->flatMap->responses;

        $scores = ($execution->executionSurvey ? $this->surveyScores([$execution->executionSurvey->id]) : collect())
            ->concat(
                $questionnaireResponses->flatMap->answers
                    ->pluck('numeric_value')
                    ->filter(fn ($value) => $value !== null)
                    ->map(fn ($value) => (float) $value)
            )
            ->values();

        return [
            'code' => $execution->internal_code,
            'course' => $execution->course_name,
            'company' => $execution->company?->name,
            'start_date' => $execution->start_date,
            'status' => $execution->status,
            'participants' => (int) $execution->participants_count,
            'hours' => (float) $execution->course_hours,
            'attendance_total' => (int) ($attendance->total ?? 0),
            'attendance_present' => (int) ($attendance->present ?? 0),
            'attendance' => $this->percent((int) ($attendance->present ?? 0), (int) ($attendance->total ?? 0)),
            'graded' => $graded,
            'approved' => $approved,
            'approval' => $this->percent($approved, $graded),
            'survey_scores' => $scores,
            'satisfaction' => $scores->isNotEmpty() ? round($scores->avg(), 2) : null,
            'survey_responses' => ($execution->executionSurvey?->responses()->count() ?? 0) + $questionnaireResponses->count(),
        ];
    }

    private function training(Collection $executions, Collection $rows, CarbonInterface $from, CarbonInterface $to): array
    {
        $present = $rows->sum('attendance_present');
        $records = $rows->sum('attendance_total');
        $approved = $rows->sum('approved');
        $graded = $rows->sum('graded');

        return [
            $this->kpi('Ejecuciones', $executions->count(), $this->plural($executions->where('status', 'finalizada')->count(), 'finalizada', 'finalizadas')),
            $this->kpi('Participantes inscritos', $rows->sum('participants')),
            $this->kpi('Horas de capacitación', $this->number($executions->sum('course_hours'), 0), 'Suma de las horas de cada curso'),
            $this->kpi('Asistencia', $this->percentLabel($present, $records), $records ? "{$present} de {$records} registros presentes" : 'Sin asistencia registrada'),
            $this->kpi('Aprobación', $this->percentLabel($approved, $graded), $graded ? "{$approved} de {$graded} participantes con nota" : 'Sin notas registradas'),
            $this->kpi('Diplomas emitidos', Diploma::whereBetween('issued_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->count()),
        ];
    }

    private function satisfaction(Collection $rows, CarbonInterface $from, CarbonInterface $to): array
    {
        $students = $rows->flatMap(fn ($row) => $row['survey_scores']);

        $clients = QuestionnaireResponse::query()
            ->whereHas('questionnaire', fn ($q) => $q->where('type', QuestionnaireType::ClientSatisfaction->value))
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get(['id', 'result'])
            ->pluck('result.average')
            ->filter(fn ($value) => $value !== null);

        return [
            $this->kpi('Satisfacción de participantes', $students->isNotEmpty() ? $this->number($students->avg()) : '—',
                $rows->sum('survey_responses') . ' respuestas a la encuesta de las ejecuciones'),
            $this->kpi('Satisfacción de clientes', $clients->isNotEmpty() ? $this->number($clients->avg()) : '—',
                $clients->count() . ' respuestas a la encuesta de clientes (escala 1 a 7)'),
        ];
    }

    private function quality(CarbonInterface $from, CarbonInterface $to): array
    {
        $range = [$from->toDateString(), $to->toDateString()];

        $ncOpened = NonConformity::whereBetween('detected_at', $range)->count();
        $ncClosed = NonConformity::whereBetween('closed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->count();
        $ncOpen = NonConformity::where('status', '!=', 'closed')->count();

        $audits = InternalAudit::whereBetween('planned_date', $range)->where('status', '!=', 'cancelled');
        $auditsPlanned = (clone $audits)->count();
        $auditsDone = (clone $audits)->where('status', 'done')->count();

        $evaluations = ProviderEvaluation::whereBetween('evaluated_at', $range)->get(['result']);
        $providersOk = $evaluations->whereIn('result', ['approved', 'conditional'])->count();

        $expired = Equipment::where('requires_calibration', true)->where('next_calibration_at', '<', now()->toDateString())->count();
        $unreported = ClientProperty::where('status', 'incident')->whereNull('client_notified_at')->count();

        return [
            $this->kpi('No conformidades detectadas', $ncOpened, "{$ncClosed} cerradas en el período · {$ncOpen} abiertas hoy", $ncOpen ? 'warning' : null),
            $this->kpi('Auditorías internas', "{$auditsDone} de {$auditsPlanned}", 'Realizadas de las programadas en el período'),
            $this->kpi('Proveedores evaluados', $evaluations->count(), $evaluations->isNotEmpty() ? "{$providersOk} aprobados (con o sin observaciones)" : 'Sin evaluaciones en el período'),
            $this->kpi('Equipos con calibración vencida', $expired, 'Hoy', $expired ? 'critical' : null),
            $this->kpi('Bienes del cliente sin informar', $unreported, 'Extraviados o dañados sin aviso al cliente', $unreported ? 'critical' : null),
        ];
    }

    /** No conformidades detectadas en el período, por origen. */
    private function nonConformitiesBySource(CarbonInterface $from, CarbonInterface $to): array
    {
        return NonConformity::whereBetween('detected_at', [$from->toDateString(), $to->toDateString()])
            ->get(['source', 'status'])
            ->groupBy(fn ($nc) => self::NC_SOURCES[$nc->source] ?? self::NC_SOURCES[null])
            ->map(fn ($group, $label) => [
                'source' => $label,
                'total' => $group->count(),
                'closed' => $group->where('status', 'closed')->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    /** Notas numéricas (preguntas de opción) de las encuestas de ejecución indicadas. */
    private function surveyScores(array $executionSurveyIds): Collection
    {
        return ExecutionSurveyAnswer::query()
            ->join('execution_survey_responses', 'execution_survey_responses.id', '=', 'execution_survey_answers.execution_survey_response_id')
            ->join('survey_template_fields', 'survey_template_fields.id', '=', 'execution_survey_answers.survey_template_field_id')
            ->whereIn('execution_survey_responses.execution_survey_id', $executionSurveyIds)
            ->whereIn('survey_template_fields.type', ['radio', 'select'])
            ->pluck('execution_survey_answers.value')
            ->filter(fn ($value) => is_numeric($value))
            ->map(fn ($value) => (float) $value)
            ->values();
    }

    private function kpi(string $label, int|float|string $value, ?string $detail = null, ?string $alert = null): array
    {
        return compact('label', 'value', 'detail', 'alert');
    }

    private function plural(int $count, string $one, string $many): string
    {
        return $count . ' ' . ($count === 1 ? $one : $many);
    }

    private function percent(int $part, int $total): ?int
    {
        return $total ? (int) round($part * 100 / $total) : null;
    }

    private function percentLabel(int $part, int $total): string
    {
        return $total ? $this->percent($part, $total) . ' %' : '—';
    }

    public function number(float|int|null $value, int $decimals = 1): string
    {
        return $value === null ? '—' : number_format((float) $value, $decimals, ',', '.');
    }
}
