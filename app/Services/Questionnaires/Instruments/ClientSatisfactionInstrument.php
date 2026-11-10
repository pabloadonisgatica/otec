<?php

namespace App\Services\Questionnaires\Instruments;

use App\Models\QuestionnaireResponse;

/**
 * NCH 2728 — 8.0 Encuesta de satisfacción del cliente (empresa).
 *
 * La responde el contacto de la empresa cliente al terminar el servicio.
 * Las preguntas son fijas (definidas aquí) y se califican de 1 a 7; reutiliza
 * el cálculo, el resumen y la exportación de la encuesta de satisfacción.
 */
class ClientSatisfactionInstrument extends SatisfactionInstrument
{
    private const SCALE = ['1', '2', '3', '4', '5', '6', '7'];

    private const SECTIONS = [
        'Atención y coordinación' => [
            'La atención y la comunicación con la OTEC fueron oportunas y claras.',
            'La propuesta y el presupuesto respondieron a lo que solicitamos.',
            'La coordinación de fechas, horarios y logística fue adecuada.',
        ],
        'Ejecución de la capacitación' => [
            'Los relatores demostraron dominio de los contenidos.',
            'Los contenidos fueron pertinentes para las necesidades de nuestra organización.',
            'Se cumplieron los plazos y horarios comprometidos.',
            'La documentación entregada (asistencia, diplomas, informes) fue completa y oportuna.',
        ],
        'Resultados' => [
            'La capacitación aportó a los objetivos de nuestra organización.',
            'Evaluación general del servicio de la OTEC.',
        ],
    ];

    public function __construct()
    {
        parent::__construct(self::definition());
    }

    public function key(): string
    {
        return 'client_satisfaction';
    }

    public function title(): string
    {
        return 'Encuesta de satisfacción del cliente';
    }

    public function templateDescription(): ?string
    {
        return 'Califique de 1 a 7, donde 1 es muy malo y 7 es excelente.';
    }

    /** Sin columna "Relator": la encuesta evalúa a la OTEC, no a un relator. */
    public function exportHeaders(): array
    {
        return array_slice(parent::exportHeaders(), 1);
    }

    public function exportRow(QuestionnaireResponse $response): array
    {
        return array_slice(parent::exportRow($response), 1);
    }

    private static function definition(): array
    {
        $number = 0;
        $sections = [];

        // foreach (no array_map con fn): la numeración debe avanzar entre secciones.
        foreach (self::SECTIONS as $title => $questions) {
            $fields = [];

            foreach ($questions as $label) {
                $fields[] = [
                    'number' => ++$number,
                    'label' => $label,
                    'type' => 'radio',
                    'options' => self::SCALE,
                    'required' => true,
                ];
            }

            $sections[] = ['title' => $title, 'description' => null, 'fields' => $fields];
        }

        $sections[] = [
            'title' => 'Comentarios',
            'description' => null,
            'fields' => [
                ['number' => ++$number, 'label' => '¿Volvería a contratar a la OTEC?', 'type' => 'select', 'options' => ['Sí', 'Tal vez', 'No'], 'required' => true],
                ['number' => ++$number, 'label' => '¿Qué podríamos mejorar?', 'type' => 'textarea', 'options' => [], 'required' => false],
            ],
        ];

        return [
            'instructor_name' => '',
            'template' => ['id' => null, 'name' => null, 'description' => null, 'banner_path' => null, 'sections' => $sections],
        ];
    }
}
