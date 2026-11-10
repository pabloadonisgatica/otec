@php
    $query = ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
    $percent = fn ($value) => $value === null ? '—' : $value . ' %';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Indicadores y Análisis de Datos</h2>

            <a href="{{ route('quality.indicators.export', $query) }}"
               class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-gray-50">
                Exportar a Excel
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <x-breadcrumb :items="[
                ['label' => 'Ver Norma', 'url' => route('quality.norm.index')],
                ['label' => 'Indicadores y Análisis de Datos'],
            ]" />

            {{-- Período --}}
            <form method="GET" action="{{ route('quality.indicators.index') }}"
                  class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-xs text-gray-500">Desde</label>
                    <input type="date" name="from" value="{{ $query['from'] }}" class="mt-1 text-sm rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-xs text-gray-500">Hasta</label>
                    <input type="date" name="to" value="{{ $query['to'] }}" class="mt-1 text-sm rounded-md border-gray-300">
                </div>
                <button class="px-4 py-2 rounded-md bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest hover:bg-gray-700">Ver período</button>
                <p class="text-xs text-gray-500 md:ml-auto max-w-md">
                    NCh 2728 · 5.4 y 8.0. Se calcula con los datos de la plataforma. Las ejecuciones del período son las que parten entre esas fechas.
                </p>
                @error('to') <p class="w-full text-sm text-red-600">{{ $message }}</p> @enderror
            </form>

            {{-- Indicadores --}}
            @foreach ($data['groups'] as $group => $kpis)
                <section>
                    <h3 class="mb-2 text-sm font-semibold uppercase tracking-wide text-gray-500">{{ $group }}</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($kpis as $kpi)
                            <div class="bg-white shadow-sm sm:rounded-lg p-5">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-sm text-gray-600">{{ $kpi['label'] }}</p>
                                    @if ($kpi['alert'])
                                        <x-ui.badge :tone="$kpi['alert']">{{ $kpi['alert'] === 'critical' ? 'Requiere acción' : 'Revisar' }}</x-ui.badge>
                                    @endif
                                </div>
                                <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $kpi['value'] }}</p>
                                @if ($kpi['detail'])
                                    <p class="mt-1 text-xs text-gray-500">{{ $kpi['detail'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            {{-- Análisis por ejecución --}}
            <section class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="font-semibold text-gray-800">Análisis por ejecución</h3>
                    <p class="text-xs text-gray-500">Asistencia, aprobación y satisfacción de cada ejecución del período.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left border-b bg-gray-50">
                                <th class="py-2 px-3">Ejecución</th>
                                <th class="py-2 px-3">Curso</th>
                                <th class="py-2 px-3">Empresa</th>
                                <th class="py-2 px-3">Estado</th>
                                <th class="py-2 px-3 text-right">Participantes</th>
                                <th class="py-2 px-3 text-right">Asistencia</th>
                                <th class="py-2 px-3 text-right">Aprobación</th>
                                <th class="py-2 px-3 text-right">Satisfacción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data['executions'] as $row)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="py-2 px-3 font-mono text-gray-700 whitespace-nowrap">{{ $row['code'] }}</td>
                                    <td class="py-2 px-3">{{ $row['course'] }}</td>
                                    <td class="py-2 px-3 text-gray-600">{{ $row['company'] ?? '—' }}</td>
                                    <td class="py-2 px-3"><x-ui.status-badge domain="execution" :status="$row['status']" /></td>
                                    <td class="py-2 px-3 text-right tabular-nums">{{ $row['participants'] }}</td>
                                    <td class="py-2 px-3 text-right tabular-nums">{{ $percent($row['attendance']) }}</td>
                                    <td class="py-2 px-3 text-right tabular-nums">{{ $percent($row['approval']) }}</td>
                                    <td class="py-2 px-3 text-right tabular-nums whitespace-nowrap">
                                        {{ $number($row['satisfaction']) }}
                                        @if ($row['survey_responses'])
                                            <span class="text-xs text-gray-500">({{ $row['survey_responses'] }})</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-6 text-center text-gray-500">No hay ejecuciones que partan en este período.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- No conformidades por origen --}}
            <section class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="font-semibold text-gray-800">No conformidades por origen</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left border-b bg-gray-50">
                                <th class="py-2 px-3">Origen</th>
                                <th class="py-2 px-3 text-right">Detectadas</th>
                                <th class="py-2 px-3 text-right">Cerradas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data['nonConformities'] as $item)
                                <tr class="border-b">
                                    <td class="py-2 px-3">{{ $item['source'] }}</td>
                                    <td class="py-2 px-3 text-right tabular-nums">{{ $item['total'] }}</td>
                                    <td class="py-2 px-3 text-right tabular-nums">{{ $item['closed'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-gray-500">Sin no conformidades detectadas en el período.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
