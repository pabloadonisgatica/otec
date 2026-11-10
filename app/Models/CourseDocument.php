<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * NCH 2728 — 7.5 Reglamento del curso y material didáctico.
 */
class CourseDocument extends Model
{
    public const TYPES = [
        'reglamento' => 'Reglamento del curso',
        'material' => 'Material didáctico',
    ];

    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'];

    public const MAX_MB = 20;

    /** Límite efectivo por archivo (no supera lo que permite el servidor). */
    public static function maxMb(): int
    {
        return \App\Support\UploadLimit::megabytes(self::MAX_MB);
    }

    protected $fillable = [
        'course_id',
        'type',
        'name',
        'file_path',
        'original_name',
        'size',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function sizeLabel(): string
    {
        return $this->size < 1048576
            ? max(1, (int) round($this->size / 1024)) . ' KB'
            : str_replace('.', ',', number_format($this->size / 1048576, 1)) . ' MB';
    }
}
