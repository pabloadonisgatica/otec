<?php

namespace App\Http\Controllers;

use App\Http\Requests\CourseDocumentRequest;
use App\Models\Course;
use App\Models\CourseDocument;
use App\Services\CourseDocumentService;

/**
 * NCH 2728 — 7.5 Reglamento del curso y material didáctico.
 */
class CourseDocumentController extends Controller
{
    public function __construct(private CourseDocumentService $documents)
    {
    }

    public function store(CourseDocumentRequest $request, Course $course)
    {
        $stored = $this->documents->store($course, $request->validated('type'), $this->rows($request));

        return redirect()
            ->to(route('courses.edit', $course) . '#documentos')
            ->with('status', $stored === 1 ? 'Se subió 1 documento.' : "Se subieron {$stored} documentos.");
    }

    public function download(Course $course, CourseDocument $document)
    {
        return $this->documents->download($document);
    }

    public function destroy(Course $course, CourseDocument $document)
    {
        $this->documents->delete($document);

        return redirect()
            ->to(route('courses.edit', $course) . '#documentos')
            ->with('status', 'Documento eliminado.');
    }

    /** Junta cada archivo con su nombre (documents[i][file] + documents[i][label]). */
    private function rows(CourseDocumentRequest $request): array
    {
        return collect($request->file('documents'))
            ->map(fn ($row, $index) => [
                'file' => $row['file'] ?? null,
                'label' => $request->input("documents.{$index}.label"),
            ])
            ->all();
    }
}
