<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * NCH 2728 — 7.6 Equipos de seguimiento y medición (instrumentos usados en
 * evaluaciones prácticas: balanzas, multímetros, simuladores, etc.) y su calibración.
 */
class Equipment extends Model
{
    protected $table = 'equipment';

    /** estado => [texto, tono del chip] */
    public const STATUSES = [
        'operational' => ['Operativo', 'success'],
        'maintenance' => ['En mantención', 'warning'],
        'out_of_service' => ['Fuera de servicio', 'critical'],
    ];

    /** Días de aviso antes del vencimiento de la calibración. */
    public const WARNING_DAYS = 30;

    protected $fillable = [
        'code', 'name', 'brand_model', 'serial_number', 'location', 'responsible',
        'status', 'requires_calibration', 'calibration_frequency_months',
        'last_calibration_at', 'next_calibration_at', 'certificate_path',
        'certificate_name', 'observations',
    ];

    protected $casts = [
        'requires_calibration' => 'boolean',
        'calibration_frequency_months' => 'integer',
        'last_calibration_at' => 'date',
        'next_calibration_at' => 'date',
    ];

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function statusTone(): string
    {
        return self::STATUSES[$this->status][1] ?? 'info';
    }

    /** Estado de la calibración: [texto, tono]. */
    public function calibrationState(): array
    {
        if (! $this->requires_calibration) {
            return ['No requiere', 'info'];
        }

        if (! $this->next_calibration_at) {
            return ['Sin fecha', 'attention'];
        }

        $days = (int) now()->startOfDay()->diffInDays($this->next_calibration_at, false);

        return match (true) {
            $days < 0 => ['Vencida', 'critical'],
            $days <= self::WARNING_DAYS => ['Vence en ' . $days . ($days === 1 ? ' día' : ' días'), 'warning'],
            default => ['Vigente', 'success'],
        };
    }

    public function scopeFilter(Builder $query, ?string $calibration, ?string $search): Builder
    {
        $today = now()->toDateString();
        $limit = now()->addDays(self::WARNING_DAYS)->toDateString();

        return $query
            ->when($calibration === 'expired', fn ($q) => $q->where('requires_calibration', true)->where('next_calibration_at', '<', $today))
            ->when($calibration === 'soon', fn ($q) => $q->where('requires_calibration', true)->whereBetween('next_calibration_at', [$today, $limit]))
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('serial_number', 'like', "%{$search}%")));
    }
}
