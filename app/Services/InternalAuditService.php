<?php

namespace App\Services;

use App\Models\AuditFinding;
use App\Models\InternalAudit;
use App\Models\QualityProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * NCH 2728 — 8.0 Programa de Auditoría.
 */
class InternalAuditService
{
    private const DISK = 'local';

    public function save(InternalAudit $audit, array $data, ?UploadedFile $report): InternalAudit
    {
        unset($data['report']);

        if ($data['status'] !== 'done') {
            $data['executed_at'] = null;
        }

        return DB::transaction(function () use ($audit, $data, $report) {
            $audit->fill($data);
            $audit->code ??= $this->nextCode(Carbon::parse($data['planned_date'])->year);

            if ($report) {
                if ($audit->report_path) {
                    Storage::disk(self::DISK)->delete($audit->report_path);
                }

                $audit->report_path = $report->storeAs(
                    'audits',
                    Str::uuid() . '.' . strtolower($report->getClientOriginalExtension()),
                    self::DISK
                );
                $audit->report_name = $report->getClientOriginalName();
            }

            $audit->save();
            $this->syncLastAuditDate();

            return $audit;
        });
    }

    public function delete(InternalAudit $audit): void
    {
        if ($audit->report_path) {
            Storage::disk(self::DISK)->delete($audit->report_path);
        }

        $audit->delete();
        $this->syncLastAuditDate();
    }

    public function report(InternalAudit $audit)
    {
        abort_unless($audit->report_path && Storage::disk(self::DISK)->exists($audit->report_path), 404);

        return Storage::disk(self::DISK)->download($audit->report_path, $audit->report_name);
    }

    public function addFinding(InternalAudit $audit, array $data): AuditFinding
    {
        return $audit->findings()->create($data);
    }

    /** Vincula el hallazgo con la no conformidad creada a partir de él. */
    public function linkNonConformity(int $findingId, int $nonConformityId): void
    {
        AuditFinding::whereKey($findingId)
            ->where('type', 'nc')
            ->whereNull('non_conformity_id')
            ->update(['non_conformity_id' => $nonConformityId]);
    }

    /** AU-2026-01, AU-2026-02… correlativo por año de la fecha programada. */
    private function nextCode(int $year): string
    {
        $prefix = "AU-{$year}-";

        $last = InternalAudit::where('code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->pluck('code')
            ->map(fn ($code) => (int) substr($code, strlen($prefix)))
            ->max() ?? 0;

        return $prefix . str_pad((string) ($last + 1), 2, '0', STR_PAD_LEFT);
    }

    /** La "Última auditoría" del perfil de calidad (4.1) sale de las auditorías realizadas. */
    private function syncLastAuditDate(): void
    {
        $last = InternalAudit::where('status', 'done')->max('executed_at');

        if ($last) {
            QualityProfile::current()->update(['last_audit_date' => $last]);
        }
    }
}
