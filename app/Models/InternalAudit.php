<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * NCH 2728 — 8.0 Auditoría interna, dentro del programa anual de auditoría.
 */
class InternalAudit extends Model
{
    /** estado => [texto, tono del chip] */
    public const STATUSES = [
        'planned' => ['Programada', 'info'],
        'done' => ['Realizada', 'success'],
        'cancelled' => ['Cancelada', 'attention'],
    ];

    protected $fillable = [
        'code', 'planned_date', 'scope', 'audited_area', 'auditor', 'status',
        'executed_at', 'conclusion', 'report_path', 'report_name',
    ];

    protected $casts = [
        'planned_date' => 'date',
        'executed_at' => 'date',
    ];

    public function findings(): HasMany
    {
        return $this->hasMany(AuditFinding::class)->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function statusTone(): string
    {
        if ($this->status === 'planned' && $this->planned_date?->isPast() && ! $this->planned_date->isToday()) {
            return 'warning';
        }

        return self::STATUSES[$this->status][1] ?? 'info';
    }

    /** Programada con fecha pasada: se atrasó. */
    public function isOverdue(): bool
    {
        return $this->status === 'planned' && $this->planned_date->lt(today());
    }
}
