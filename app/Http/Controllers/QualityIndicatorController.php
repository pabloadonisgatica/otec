<?php

namespace App\Http\Controllers;

use App\Services\QualityIndicatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * NCH 2728 — 5.4 Panel de Indicadores / 8.0 Indicadores y Análisis de Datos.
 */
class QualityIndicatorController extends Controller
{
    public function __construct(private QualityIndicatorService $indicators)
    {
    }

    public function index(Request $request)
    {
        [$from, $to] = $this->period($request);

        return view('quality.indicators.index', [
            'data' => $this->indicators->build($from, $to),
            'from' => $from,
            'to' => $to,
            'number' => fn ($value, $decimals = 1) => $this->indicators->number($value, $decimals),
        ]);
    }

    public function export(Request $request)
    {
        [$from, $to] = $this->period($request);
        $data = $this->indicators->build($from, $to);

        $spreadsheet = new Spreadsheet();

        $sheet = $spreadsheet->getActiveSheet()->setTitle('Indicadores');
        $sheet->fromArray([['Período', $from->format('d-m-Y') . ' al ' . $to->format('d-m-Y')], [], ['Grupo', 'Indicador', 'Valor', 'Detalle']]);
        $row = 4;
        foreach ($data['groups'] as $group => $kpis) {
            foreach ($kpis as $kpi) {
                $sheet->fromArray([[$group, $kpi['label'], (string) $kpi['value'], $kpi['detail']]], null, "A{$row}");
                $row++;
            }
        }

        $sheet = $spreadsheet->createSheet()->setTitle('Por ejecución');
        $sheet->fromArray([['Ejecución', 'Curso', 'Empresa', 'Inicio', 'Estado', 'Participantes', 'Horas', 'Asistencia %', 'Aprobación %', 'Satisfacción', 'Respuestas encuesta']]);
        $row = 2;
        foreach ($data['executions'] as $execution) {
            $sheet->fromArray([[
                $execution['code'], $execution['course'], $execution['company'],
                optional($execution['start_date'])->format('d-m-Y'), $execution['status'],
                $execution['participants'], $execution['hours'], $execution['attendance'],
                $execution['approval'], $execution['satisfaction'], $execution['survey_responses'],
            ]], null, "A{$row}");
            $row++;
        }

        $sheet = $spreadsheet->createSheet()->setTitle('No conformidades');
        $sheet->fromArray([['Origen', 'Detectadas', 'Cerradas']]);
        $row = 2;
        foreach ($data['nonConformities'] as $item) {
            $sheet->fromArray([[$item['source'], $item['total'], $item['closed']]], null, "A{$row}");
            $row++;
        }

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            foreach (range('A', $sheet->getHighestColumn()) as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
        }
        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'indicadores-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.xlsx';

        return response()->streamDownload(fn () => (new Xlsx($spreadsheet))->save('php://output'), $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Período elegido; por defecto, el año en curso hasta hoy. */
    private function period(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : now()->startOfYear();
        $to = $request->filled('to') ? Carbon::parse($request->input('to')) : now();

        return [$from->startOfDay(), $to->endOfDay()];
    }
}
