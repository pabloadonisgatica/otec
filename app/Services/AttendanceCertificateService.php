<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\Execution;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * NCH 2728 — 7.5 Certificado de Asistencia.
 *
 * Calcula la asistencia real de cada participante a partir del Libro de clases
 * (sesiones marcadas como presentes) y arma los datos del PDF.
 */
class AttendanceCertificateService
{
    public function __construct(private DiplomaSettingsService $diplomaSettings)
    {
    }

    public function hasAttendance(Execution $execution): bool
    {
        return Attendance::whereIn('execution_session_id', $execution->sessions()->select('id'))->exists();
    }

    /**
     * @param  Collection  $participants  participantes de la ejecución (con su empresa cargada)
     */
    public function build(Execution $execution, Collection $participants): array
    {
        $execution->loadMissing(['course', 'company', 'sessions.attendances']);

        $sessions = $execution->sessions->sortBy('session_date')->values();
        $totalHours = (float) $sessions->sum(fn ($session) => (float) $session->hours);
        $settings = $this->diplomaSettings->all();

        $certificates = $participants->map(function ($participant) use ($sessions, $totalHours, $execution) {
            $attended = $sessions->filter(fn ($session) => (bool) $session->attendances
                ->firstWhere('participant_id', $participant->id)?->present);

            $hours = (float) $attended->sum(fn ($session) => (float) $session->hours);

            $percent = match (true) {
                $totalHours > 0 => $hours / $totalHours * 100,
                $sessions->isNotEmpty() => $attended->count() / $sessions->count() * 100,
                default => 0,
            };

            return [
                'name' => trim($participant->first_name . ' ' . $participant->last_name),
                'rut' => $participant->rut,
                'company' => $participant->company?->name ?? $execution->company?->name,
                'sessions' => $attended->count(),
                'hours' => $this->hours($hours),
                'percent' => (int) round($percent),
            ];
        })->values();

        return [
            'otec_name' => AppSetting::get('otec_name'),
            'logo_path' => $this->publicFile(AppSetting::get('app_logo')),
            'signature_path' => $this->publicFile($settings['signature_path']),
            'signer_name' => $settings['signer_name'],
            'signer_title' => $settings['signer_title'],
            'course_name' => $execution->course_name ?: $execution->course?->name,
            'code' => $execution->internal_code,
            'period' => $this->period($sessions->first()?->session_date, $sessions->last()?->session_date),
            'total_sessions' => $sessions->count(),
            'total_hours' => $this->hours($totalHours),
            'issued_at' => $this->date(now()),
            'certificates' => $certificates,
        ];
    }

    /** "realizado el 5 de noviembre de 2026" o "realizado entre el … y el …". */
    private function period($start, $end): ?string
    {
        if (! $start) {
            return null;
        }

        $from = $this->date($start);
        $to = $this->date($end);

        return $from === $to ? "realizado el {$from}" : "realizado entre el {$from} y el {$to}";
    }

    private function date($value): ?string
    {
        return $value ? Carbon::parse($value)->locale('es')->translatedFormat('j \d\e F \d\e Y') : null;
    }

    private function hours(float $hours): string
    {
        return rtrim(rtrim(number_format($hours, 1, ',', '.'), '0'), ',');
    }

    private function publicFile(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path)
            ? Storage::disk('public')->path($path)
            : null;
    }
}
