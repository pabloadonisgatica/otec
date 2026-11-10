<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hallazgo de una auditoría interna. Las no conformidades se registran también
 * en el módulo de No Conformidades para su tratamiento.
 */
class AuditFinding extends Model
{
    /** tipo => [texto, tono del chip] */
    public const TYPES = [
        'nc' => ['No conformidad', 'critical'],
        'observation' => ['Observación', 'warning'],
        'improvement' => ['Oportunidad de mejora', 'info'],
    ];

    protected $fillable = ['internal_audit_id', 'type', 'clause', 'description', 'non_conformity_id'];

    public function audit(): BelongsTo
    {
        return $this->belongsTo(InternalAudit::class, 'internal_audit_id');
    }

    public function nonConformity(): BelongsTo
    {
        return $this->belongsTo(NonConformity::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function typeTone(): string
    {
        return self::TYPES[$this->type][1] ?? 'info';
    }
}
