<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Execution;
use App\Services\AttendanceService;
use App\Services\EvaluationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ClassBookController extends Controller
{
    /**
     * Guardar la asistencia de todas las sesiones
     * (matriz participante x sesión).
     */
    public function updateAttendance(
        Request $request,
        Execution $execution,
        AttendanceService $attendanceService
    ) {
        abort_if(
            $execution->isFinalized(),
            403,
            'La ejecución está finalizada. Reábrela para poder editar la asistencia.'
        );

        $validated = $request->validate([
            'attendance' => ['nullable', 'array'],
            'attendance.*' => ['array'],
            'attendance.*.*' => ['integer'],
        ]);

        $attendanceService->saveMatrix(
            $execution,
            $validated['attendance'] ?? []
        );

        return redirect()
            ->route('executions.show', [
                $execution,
                'tab' => 'classbook',
            ])
            ->with(
                'status',
                'Asistencia guardada correctamente.'
            );
    }

    /**
     * Guardar las notas finales de los participantes.
     */
    public function updateGrades(
        Request $request,
        Execution $execution,
        EvaluationService $evaluationService
    ) {
        abort_if(
            $execution->isFinalized(),
            403,
            'La ejecución está finalizada. Reábrela para poder editar las notas.'
        );

        $validated = $request->validate([
            'grades' => ['nullable', 'array'],
            'grades.*' => ['nullable', 'numeric', 'min:1', 'max:7'],
        ]);

        $evaluationService->save(
            $execution,
            $validated['grades'] ?? []
        );

        return redirect()
            ->route('executions.show', [
                $execution,
                'tab' => 'classbook',
            ])
            ->with(
                'status',
                'Notas guardadas correctamente.'
            );
    }

    /**
     * Libro de Control de Clases en blanco para imprimir: carta horizontal,
     * una hoja de asistencia por sesión. Sin sesiones generadas, sale una
     * sola hoja con la fecha para completar a mano.
     */
    public function pdf(Execution $execution)
    {
        $execution->load([
            'course',
            'company',
            'sessions',
            'participants.company',
            'instructors',
        ]);

        $sessions = $execution->sessions
            ->sortBy(fn ($session) => $session->session_date . ' ' . $session->start_time)
            ->values();

        // DomPDF guarda aquí la caché de las fuentes.
        File::ensureDirectoryExists(storage_path('fonts'));

        $pdf = Pdf::loadView('executions.classbook-pdf', [
            'execution' => $execution,
            'otecName' => AppSetting::get('otec_name', 'Nombre de la OTEC no configurado'),
            'sheets' => $sessions->isEmpty() ? collect([null]) : $sessions,
            'fonts' => [
                'regular' => resource_path('fonts/PlusJakartaSans-Regular.ttf'),
                'bold' => resource_path('fonts/PlusJakartaSans-Bold.ttf'),
            ],
        ])->setPaper('letter', 'landscape');

        return $pdf->stream('libro-de-clases-' . $execution->internal_code . '.pdf');
    }
}
