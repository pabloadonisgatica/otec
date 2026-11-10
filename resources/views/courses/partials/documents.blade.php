{{--
    NCH 2728 — 7.5 Reglamento del curso y material didáctico.
    Formulario propio (fuera del formulario del curso): se suben varios archivos de una vez.
--}}
@php
    $documents = $course->documents()->get()->groupBy('type');
@endphp

<div id="documentos" class="mt-6 bg-white shadow-sm sm:rounded-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="font-semibold text-gray-900">Reglamento y material didáctico</h3>
        <p class="text-sm text-gray-500">NCh 2728 · 7.5 — Documentos que se entregan a los participantes de este curso.</p>
    </div>

    <div class="p-6 space-y-6">

        {{-- Documentos cargados --}}
        @foreach (\App\Models\CourseDocument::TYPES as $type => $typeLabel)
            <div>
                <p class="text-sm font-medium text-gray-700 mb-2">{{ $typeLabel }}</p>

                @if (($documents[$type] ?? collect())->isEmpty())
                    <p class="text-sm text-gray-500">Sin documentos.</p>
                @else
                    <ul class="divide-y divide-gray-100 rounded-md border border-gray-200">
                        @foreach ($documents[$type] as $document)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-3 py-2">
                                <div class="min-w-0">
                                    <a href="{{ route('courses.documents.download', [$course, $document]) }}"
                                       class="text-sm font-medium text-indigo-700 hover:underline">
                                        {{ $document->name }}
                                    </a>
                                    <p class="text-xs text-gray-500">
                                        {{ $document->original_name }} · {{ $document->sizeLabel() }} · {{ $document->created_at->format('d-m-Y') }}
                                    </p>
                                </div>

                                <form method="POST" action="{{ route('courses.documents.destroy', [$course, $document]) }}"
                                      onsubmit="return confirm('¿Eliminar este documento?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-red-600 hover:underline">Eliminar</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach

        {{-- Subir --}}
        <form method="POST" action="{{ route('courses.documents.store', $course) }}" enctype="multipart/form-data"
              class="space-y-4 border-t border-gray-200 pt-6">
            @csrf

            <div class="max-w-xs">
                <label class="block text-sm font-medium text-gray-700 mb-1">Tipo</label>
                <select name="type" class="w-full border-gray-300 rounded-md shadow-sm" required>
                    @foreach (\App\Models\CourseDocument::TYPES as $type => $typeLabel)
                        <option value="{{ $type }}" @selected(old('type') === $type)>{{ $typeLabel }}</option>
                    @endforeach
                </select>
                @error('type') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <x-documents-uploader
                label="Archivos"
                :max-mb="\App\Models\CourseDocument::maxMb()"
                :extensions="\App\Models\CourseDocument::EXTENSIONS"
                placeholder="Nombre del documento (ej: Reglamento 2026, Presentación módulo 1)" />

            <div class="flex justify-end">
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-500">
                    Subir documentos
                </button>
            </div>
        </form>
    </div>
</div>
