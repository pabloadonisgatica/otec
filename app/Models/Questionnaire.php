<?php

namespace App\Models;

use App\Enums\QuestionnaireType;
use App\Services\Questionnaires\Instruments\Instrument;
use App\Services\Questionnaires\Instruments\InstrumentRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Encuesta independiente (módulo Encuestas). Se comparte por link + QR.
 */
class Questionnaire extends Model
{
    use SoftDeletes;

    /** La app guarda en UTC; las fechas se ingresan y muestran en hora de Chile. */
    public const TIMEZONE = 'America/Santiago';

    public const RESPONDENT_FIELDS = [
        'first_name' => 'Nombre',
        'last_name' => 'Apellido',
        'email' => 'Correo',
        'organization' => 'Organización',
    ];

    public const STATUSES = [
        'active' => 'Activa',
        'inactive' => 'Inactiva',
        'closed' => 'Cerrada',
    ];

    protected $fillable = [
        'type',
        'name',
        'description',
        'is_active',
        'is_template',
        'closes_at',
        'company_id',
        'course_id',
        'execution_id',
        'respondent_fields',
        'settings',
        'banner_path',
    ];

    protected $casts = [
        'type' => QuestionnaireType::class,
        'is_active' => 'boolean',
        'is_template' => 'boolean',
        'closes_at' => 'datetime',
        'respondent_fields' => 'array',
        'settings' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Questionnaire $questionnaire) {
            $questionnaire->token ??= Str::random(32);
        });
    }

    public function sections(): HasMany
    {
        return $this->hasMany(QuestionnaireSection::class)->orderBy('sort_order');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuestionnaireQuestion::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(QuestionnaireResponse::class);
    }

    /** Preguntas en el orden en que se muestran (sección y luego pregunta). */
    public function orderedQuestions(): Collection
    {
        return $this->sections()->with('questions')->get()->flatMap->questions->values();
    }

    public function publicUrl(): string
    {
        return route('questionnaires.public.show', $this->token);
    }

    /** Por qué no recibe respuestas (para la página pública), o null si sí recibe. */
    public function unavailableReason(): ?string
    {
        return match ($this->status()) {
            'inactive' => 'Esta encuesta no está disponible en este momento.',
            'closed' => 'Esta encuesta cerró el ' . $this->closesAtLocal() . ' y ya no recibe respuestas.',
            default => null,
        };
    }

    /** Instrumento cerrado de esta encuesta (null en las libres o si aún no está implementado). */
    public function instrument(): ?Instrument
    {
        return InstrumentRegistry::for($this->type, $this);
    }

    /** Solo las encuestas libres tienen constructor; los instrumentos son fijos. */
    public function hasBuilder(): bool
    {
        return ! $this->type->isInstrument();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(Execution::class);
    }

    /**
     * Relatores de la ejecución asociada (id => nombre). Los evalúa la
     * encuesta de satisfacción en vez de un relator escrito a mano.
     * Las encuestas que ya tienen un relator escrito a mano (creadas antes de
     * este cambio) lo conservan: no cambian a mitad de camino.
     */
    public function executionInstructors(): array
    {
        if ($this->hasManualInstructor()) {
            return [];
        }

        return $this->execution?->instructors->pluck('name', 'id')->all() ?? [];
    }

    /** Encuesta de satisfacción con el nombre del relator escrito a mano. */
    public function hasManualInstructor(): bool
    {
        return trim((string) ($this->settings['instructor_name'] ?? '')) !== '';
    }

    /** active | inactive | closed */
    public function status(): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }

        return $this->closes_at && $this->closes_at->isPast() ? 'closed' : 'active';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status()];
    }

    public function acceptsResponses(): bool
    {
        return $this->status() === 'active';
    }

    /**
     * Datos que se piden a quien responde: los del instrumento, o los configurados.
     *
     * @return array<string, string> campo => required|optional (solo los que se piden)
     */
    public function respondentFields(): array
    {
        $fields = $this->type?->fixedRespondentFields() ?? (array) $this->respondent_fields;

        return array_intersect_key($fields, self::RESPONDENT_FIELDS);
    }

    /**
     * Empresa, curso y ejecución a los que está asociada la encuesta, para
     * mostrarlos como contexto a quien responde.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function contextChips(): array
    {
        $execution = $this->execution;
        $course = $execution?->course ?? $this->course;
        $company = $execution?->company ?? $course?->company ?? $this->company;

        return array_values(array_filter([
            $company ? ['label' => 'Empresa', 'value' => $company->name] : null,
            ($course || $execution) ? ['label' => 'Curso', 'value' => $course?->name ?? $execution->course_name] : null,
            $execution ? ['label' => 'Ejecución', 'value' => $execution->internal_code ?: '#' . $execution->id] : null,
        ], fn ($chip) => $chip && filled($chip['value'])));
    }

    /** Nombre de la empresa asociada (directa o vía curso/ejecución). */
    public function contextCompanyName(): ?string
    {
        return collect($this->contextChips())->firstWhere('label', 'Empresa')['value'] ?? null;
    }

    /**
     * Datos que se le preguntan a quien responde. La organización no se pregunta
     * si la encuesta ya está asociada a una empresa: se completa sola.
     *
     * @return array<string, string>
     */
    public function askedRespondentFields(): array
    {
        $fields = $this->respondentFields();

        if ($this->contextCompanyName()) {
            unset($fields['organization']);
        }

        return $fields;
    }

    public function isAnonymous(): bool
    {
        return $this->respondentFields() === [];
    }

    /** Texto de la asociación para listados: "Ejecución EJ-2026-003", "Curso X"… */
    public function associationLabel(): ?string
    {
        if ($this->execution) {
            return 'Ejecución ' . trim(($this->execution->internal_code ?? '') . ' ' . $this->execution->course_name);
        }

        if ($this->course) {
            return 'Curso ' . $this->course->name;
        }

        return $this->company ? 'Empresa ' . $this->company->name : null;
    }

    /** Encuesta libre creada a partir de una plantilla guardada. */
    public function createdFromTemplate(): bool
    {
        return ! empty($this->settings['from_template_id']);
    }

    /** Solo una encuesta libre "original" (no copiada de una plantilla) se guarda como plantilla. */
    public function canBeTemplate(): bool
    {
        return $this->type === QuestionnaireType::Custom && ! $this->createdFromTemplate();
    }

    public function associationType(): string
    {
        return match (true) {
            (bool) $this->execution_id => 'execution',
            (bool) $this->course_id => 'course',
            (bool) $this->company_id => 'company',
            default => 'none',
        };
    }

    public function bannerUrl(): ?string
    {
        return $this->banner_path ? asset('storage/' . $this->banner_path) : null;
    }

    public function closesAtLocal(): ?string
    {
        return $this->closes_at?->copy()->timezone(self::TIMEZONE)->format('d-m-Y H:i');
    }

    /** Filtros del listado. */
    public function scopeListFilters(Builder $query, ?string $search, ?string $status, ?string $type): Builder
    {
        return $query
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($status === 'closed', fn ($q) => $q->where('is_active', true)
                ->whereNotNull('closes_at')->where('closes_at', '<=', now()))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('closes_at')->orWhere('closes_at', '>', now())));
    }
}
