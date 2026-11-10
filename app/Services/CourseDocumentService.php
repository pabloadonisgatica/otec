<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Reglamento y material didáctico del curso. Los archivos quedan en el disco
 * privado y se descargan solo con sesión iniciada.
 */
class CourseDocumentService
{
    private const DISK = 'local';

    /**
     * @param  array  $rows  [['file' => UploadedFile, 'label' => ?string], ...]
     */
    public function store(Course $course, string $type, array $rows): int
    {
        $stored = 0;

        DB::transaction(function () use ($course, $type, $rows, &$stored) {
            foreach ($rows as $row) {
                $file = $row['file'] ?? null;

                if (! $file) {
                    continue;
                }

                $name = trim((string) ($row['label'] ?? ''));
                $original = $file->getClientOriginalName();

                $course->documents()->create([
                    'type' => $type,
                    'name' => $name !== '' ? $name : pathinfo($original, PATHINFO_FILENAME),
                    'file_path' => $file->storeAs(
                        "courses/{$course->id}/documents",
                        Str::uuid() . '.' . strtolower($file->getClientOriginalExtension()),
                        self::DISK
                    ),
                    'original_name' => $original,
                    'size' => $file->getSize(),
                ]);

                $stored++;
            }
        });

        return $stored;
    }

    public function download(CourseDocument $document)
    {
        abort_unless(Storage::disk(self::DISK)->exists($document->file_path), 404);

        return Storage::disk(self::DISK)->download($document->file_path, $document->original_name);
    }

    public function delete(CourseDocument $document): void
    {
        Storage::disk(self::DISK)->delete($document->file_path);
        $document->delete();
    }
}
