<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * NCH 2728 — 7.5 Bienes de propiedad del cliente: lo que la empresa cliente
 * entrega a la OTEC (equipos, materiales, documentos, datos personales,
 * instalaciones) mientras dura el servicio.
 */
class ClientProperty extends Model
{
    public const CATEGORIES = [
        'equipment' => 'Equipo o herramienta',
        'material' => 'Material o insumo',
        'document' => 'Documento',
        'personal_data' => 'Datos personales',
        'facility' => 'Instalación o sala',
        'other' => 'Otro',
    ];

    /** estado => [texto, tono del chip] */
    public const STATUSES = [
        'custody' => ['En custodia', 'info'],
        'returned' => ['Devuelto', 'success'],
        'incident' => ['Extraviado o dañado', 'critical'],
    ];

    protected $fillable = [
        'company_id', 'execution_id', 'category', 'description', 'quantity',
        'received_at', 'received_condition', 'responsible', 'status',
        'returned_at', 'incident', 'client_notified_at', 'observations',
    ];

    protected $casts = [
        'received_at' => 'date',
        'returned_at' => 'date',
        'client_notified_at' => 'date',
        'quantity' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(Execution::class);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function statusTone(): string
    {
        return self::STATUSES[$this->status][1] ?? 'info';
    }

    public function scopeFilter(Builder $query, ?string $status, ?string $search, ?int $companyId): Builder
    {
        return $query
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('description', 'like', "%{$search}%")
                ->orWhere('responsible', 'like', "%{$search}%")));
    }
}
