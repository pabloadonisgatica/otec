<?php

namespace App\Http\Requests;

use App\Models\CourseDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(CourseDocument::TYPES))],
            'documents' => ['required', 'array', 'max:20'],
            'documents.*.file' => ['required', 'file', 'mimes:' . implode(',', CourseDocument::EXTENSIONS), 'max:' . CourseDocument::maxMb() * 1024],
            'documents.*.label' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Elige si es reglamento o material didáctico.',
            'documents.required' => 'Agrega al menos un archivo.',
            'documents.max' => 'Puedes subir hasta 20 archivos por vez.',
            'documents.*.file.required' => 'Falta el archivo de uno de los documentos.',
            'documents.*.file.mimes' => 'Formatos permitidos: ' . strtoupper(implode(', ', CourseDocument::EXTENSIONS)) . '.',
            'documents.*.file.max' => 'Cada archivo puede pesar hasta ' . CourseDocument::maxMb() . ' MB.',
            'documents.*.file.uploaded' => 'Un archivo no se pudo subir: supera el límite de ' . CourseDocument::maxMb() . ' MB del servidor.',
        ];
    }
}
