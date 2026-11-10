@php
    $editing = $audit->exists;
    $input = 'mt-1 w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500';
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $editing ? 'Editar auditoría ' . $audit->code : 'Programar auditoría interna' }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <x-breadcrumb :items="[
                ['label' => 'Ver Norma', 'url' => route('quality.norm.index')],
                ['label' => 'Programa de Auditoría', 'url' => route('quality.audits.index')],
                ['label' => $editing ? 'Editar' : 'Nueva'],
            ]" />

            <form method="POST" enctype="multipart/form-data"
                  action="{{ $editing ? route('quality.audits.update', $audit) : route('quality.audits.store') }}"
                  x-data="{ status: @js(old('status', $audit->status)) }">
                @csrf
                @if ($editing) @method('PUT') @endif

                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-6">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">Planificación</h3>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium">Fecha programada</label>
                                <input type="date" name="planned_date" required
                                       value="{{ old('planned_date', $audit->planned_date?->format('Y-m-d')) }}" class="{{ $input }}">
                                @error('planned_date') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium">Auditor</label>
                                <input type="text" name="auditor" required value="{{ old('auditor', $audit->auditor) }}"
                                       placeholder="Nombre del auditor interno o externo" class="{{ $input }}">
                                @error('auditor') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">Alcance</label>
                            <input type="text" name="scope" required value="{{ old('scope', $audit->scope) }}"
                                   placeholder="Ej: NCh 2728 completa / Numerales 7.2 a 7.5" class="{{ $input }}">
                            @error('scope') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium">Procesos o áreas auditadas <span class="text-gray-400 font-normal">(opcional)</span></label>
                            <input type="text" name="audited_area" value="{{ old('audited_area', $audit->audited_area) }}"
                                   placeholder="Ej: Comercial, Ejecución de cursos" class="{{ $input }}">
                        </div>
                    </div>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">Ejecución</h3>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="flex flex-wrap gap-4">
                            @foreach (\App\Models\InternalAudit::STATUSES as $value => [$label])
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="radio" name="status" value="{{ $value }}" x-model="status" class="text-indigo-600">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>

                        <div x-show="status === 'done'" x-cloak class="space-y-4">
                            <div class="max-w-xs">
                                <label class="block text-sm font-medium">Fecha de realización</label>
                                <input type="date" name="executed_at"
                                       value="{{ old('executed_at', $audit->executed_at?->format('Y-m-d')) }}" class="{{ $input }}">
                                @error('executed_at') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium">Conclusión</label>
                                <textarea name="conclusion" rows="3" class="{{ $input }}"
                                          placeholder="Resumen de la auditoría y de la eficacia del sistema">{{ old('conclusion', $audit->conclusion) }}</textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-medium">Informe de auditoría (PDF o Word)</label>
                                <input type="file" name="report" accept=".pdf,.doc,.docx" class="mt-1 block text-sm">
                                @if ($audit->report_path)
                                    <p class="text-xs text-gray-500 mt-1">
                                        Actual: <a href="{{ route('quality.audits.report', $audit) }}" class="text-indigo-600 hover:underline">{{ $audit->report_name }}</a>. Si subes otro, lo reemplaza.
                                    </p>
                                @endif
                                @error('report') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <p class="text-xs text-gray-500">Los hallazgos se registran en la ficha de la auditoría, después de guardar.</p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3 mt-6">
                    <button class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-500">
                        {{ $editing ? 'Guardar cambios' : 'Programar' }}
                    </button>
                    <a href="{{ $editing ? route('quality.audits.show', $audit) : route('quality.audits.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
