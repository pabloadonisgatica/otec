<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * NCH 2728 — 5.6 / 8.0 Revisión por la Dirección: acta con los antecedentes
 * (entradas 5.6.2), las decisiones (salidas 5.6.3), las acciones acordadas y una
 * foto de los indicadores del período al momento de guardar.
 */
class ManagementReview extends Model
{
    /** Información de entrada (5.6.2). */
    public const INPUTS = [
        'audits' => 'Resultados de auditorías',
        'customer_feedback' => 'Retroalimentación del cliente',
        'process_performance' => 'Desempeño de los procesos y conformidad del servicio',
        'corrective_actions' => 'Estado de las acciones correctivas y preventivas',
        'previous_actions' => 'Seguimiento de revisiones anteriores',
        'changes' => 'Cambios que podrían afectar al sistema de calidad',
        'recommendations' => 'Recomendaciones para la mejora',
    ];

    /** Resultados de la revisión (5.6.3). */
    public const OUTPUTS = [
        'system_improvement' => 'Mejora de la eficacia del sistema y sus procesos',
        'service_improvement' => 'Mejora del servicio en relación con los requisitos del cliente',
        'resources' => 'Necesidades de recursos',
    ];

    protected $fillable = [
        'code', 'review_date', 'period_from', 'period_to', 'attendees',
        'inputs', 'outputs', 'actions', 'indicators',
    ];

    protected $casts = [
        'review_date' => 'date',
        'period_from' => 'date',
        'period_to' => 'date',
        'inputs' => 'array',
        'outputs' => 'array',
        'actions' => 'array',
        'indicators' => 'array',
    ];
}
