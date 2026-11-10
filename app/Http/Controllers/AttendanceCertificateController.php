<?php

namespace App\Http\Controllers;

use App\Models\Execution;
use App\Models\Participant;
use App\Services\AttendanceCertificateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * NCH 2728 — 7.5 Certificado de Asistencia (PDF), por participante o de toda la ejecución.
 */
class AttendanceCertificateController extends Controller
{
    public function __construct(private AttendanceCertificateService $certificates)
    {
    }

    public function index(Execution $execution)
    {
        $participants = $execution->participants()->with('company:id,name')
            ->orderBy('first_name')->orderBy('last_name')->get();

        if ($participants->isEmpty()) {
            return $this->back($execution, 'La ejecución no tiene participantes.');
        }

        return $this->pdf($execution, $participants, 'certificados-asistencia-' . $execution->internal_code);
    }

    public function show(Execution $execution, Participant $participant)
    {
        abort_unless($execution->participants()->whereKey($participant->id)->exists(), 404);

        $participant->loadMissing('company:id,name');

        return $this->pdf(
            $execution,
            collect([$participant]),
            'certificado-asistencia-' . $execution->internal_code . '-' . Str::slug($participant->first_name . ' ' . $participant->last_name)
        );
    }

    private function pdf(Execution $execution, Collection $participants, string $filename)
    {
        if (! $this->certificates->hasAttendance($execution)) {
            return $this->back($execution, 'Todavía no hay asistencia registrada en el Libro de clases de esta ejecución.');
        }

        return Pdf::loadView('executions.attendance-certificate-pdf', $this->certificates->build($execution, $participants))
            ->setPaper('letter', 'portrait')
            ->stream($filename . '.pdf');
    }

    private function back(Execution $execution, string $message)
    {
        return redirect()
            ->route('executions.show', [$execution, 'tab' => 'participants'])
            ->with('error', $message);
    }
}
