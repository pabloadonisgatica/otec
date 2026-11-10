<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Auditoría {{ $audit->code }}</h2>

            <a href="{{ route('quality.audits.edit', $audit) }}"
               class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-gray-50">
                Editar
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">

            <x-breadcrumb :items="[
                ['label' => 'Ver Norma', 'url' => route('quality.norm.index')],
                ['label' => 'Programa de Auditoría', 'url' => route('quality.audits.index', ['year' => $audit->planned_date->year])],
                ['label' => $audit->code],
            ]" />

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-6">
                <dl class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-gray-500">Estado</dt>
                        <dd class="mt-1">
                            <x-ui.badge :tone="$audit->statusTone()">{{ $audit->statusLabel() }}</x-ui.badge>
                            @if ($audit->isOverdue()) <span class="text-xs text-amber-700">Atrasada</span> @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Fecha programada</dt>
                        <dd class="mt-1 text-gray-900">{{ $audit->planned_date->format('d-m-Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Realizada</dt>
                        <dd class="mt-1 text-gray-900">{{ $audit->executed_at?->format('d-m-Y') ?? '—' }}</dd>
                    </div>
                    <div class="md:col-span-2">
                        <dt class="text-xs text-gray-500">Alcance</dt>
                        <dd class="mt-1 text-gray-900">{{ $audit->scope }}</dd>
                        @if ($audit->audited_area)
                            <dd class="text-xs text-gray-500">{{ $audit->audited_area }}</dd>
                        @endif
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Auditor</dt>
                        <dd class="mt-1 text-gray-900">{{ $audit->auditor }}</dd>
                    </div>
                    @if ($audit->conclusion)
                        <div class="md:col-span-3">
                            <dt class="text-xs text-gray-500">Conclusión</dt>
                            <dd class="mt-1 text-gray-900 whitespace-pre-line">{{ $audit->conclusion }}</dd>
                        </div>
                    @endif
                    @if ($audit->report_path)
                        <div class="md:col-span-3">
                            <dt class="text-xs text-gray-500">Informe</dt>
                            <dd class="mt-1"><a href="{{ route('quality.audits.report', $audit) }}" class="text-indigo-600 hover:underline">{{ $audit->report_name }}</a></dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Hallazgos --}}
            <div id="hallazgos" class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="font-semibold text-gray-800">Hallazgos</h3>
                    <p class="text-xs text-gray-500">Las no conformidades se registran también en No Conformidades para su tratamiento (causa raíz y acciones).</p>
                </div>

                <div class="p-6 space-y-6">
                    @if ($audit->findings->isEmpty())
                        <p class="text-sm text-gray-500">Sin hallazgos registrados.</p>
                    @else
                        <ul class="divide-y divide-gray-100 rounded-md border border-gray-200">
                            @foreach ($audit->findings as $finding)
                                <li class="flex flex-wrap items-start justify-between gap-3 px-4 py-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <x-ui.badge :tone="$finding->typeTone()">{{ $finding->typeLabel() }}</x-ui.badge>
                                            @if ($finding->clause)
                                                <span class="text-xs text-gray-500">{{ $finding->clause }}</span>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-sm text-gray-800 whitespace-pre-line">{{ $finding->description }}</p>
                                    </div>

                                    <div class="flex items-center gap-3 text-sm whitespace-nowrap">
                                        @if ($finding->type === 'nc')
                                            @if ($finding->nonConformity)
                                                <a href="{{ route('quality.non-conformities.show', $finding->nonConformity) }}" class="text-indigo-600 hover:underline">
                                                    Ver {{ $finding->nonConformity->code }}
                                                </a>
                                            @else
                                                <a href="{{ route('quality.non-conformities.create', [
                                                        'audit_finding_id' => $finding->id,
                                                        'title' => \Illuminate\Support\Str::limit($finding->description, 120, '…'),
                                                        'description' => $finding->description,
                                                        'source' => 'internal_audit',
                                                        'normative_reference' => $finding->clause,
                                                        'detected_at' => ($audit->executed_at ?? $audit->planned_date)->format('Y-m-d'),
                                                    ]) }}"
                                                   class="text-red-600 hover:underline font-medium">
                                                    Registrar no conformidad
                                                </a>
                                            @endif
                                        @endif

                                        <form method="POST" action="{{ route('quality.audits.findings.destroy', [$audit, $finding]) }}"
                                              onsubmit="return confirm('¿Eliminar este hallazgo?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-gray-500 hover:text-red-600">Eliminar</button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <form method="POST" action="{{ route('quality.audits.findings.store', $audit) }}"
                          class="grid grid-cols-1 md:grid-cols-4 gap-4 border-t border-gray-200 pt-6">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium">Tipo</label>
                            <select name="type" required class="mt-1 w-full rounded-md border-gray-300">
                                @foreach (\App\Models\AuditFinding::TYPES as $value => [$label])
                                    <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-sm font-medium">Requisito o numeral <span class="text-gray-400 font-normal">(opcional)</span></label>
                            <input type="text" name="clause" value="{{ old('clause') }}" placeholder="Ej: NCh 2728, 7.5" class="mt-1 w-full rounded-md border-gray-300">
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-sm font-medium">Descripción</label>
                            <textarea name="description" rows="2" required class="mt-1 w-full rounded-md border-gray-300">{{ old('description') }}</textarea>
                            @error('description') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-4 flex justify-end">
                            <button class="px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-500">
                                Agregar hallazgo
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
