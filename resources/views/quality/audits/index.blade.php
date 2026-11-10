<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Programa de Auditoría {{ $year }}</h2>

            <a href="{{ route('quality.audits.create') }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-500">
                Programar auditoría
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <x-breadcrumb :items="[
                ['label' => 'Ver Norma', 'url' => route('quality.norm.index')],
                ['label' => 'Programa de Auditoría'],
            ]" />

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="p-6">

                    <div class="flex flex-wrap items-center justify-between gap-4 mb-6 pb-6 border-b border-gray-200">
                        <p class="text-sm text-gray-500 max-w-2xl">
                            NCh 2728 · 8.0 — Auditorías internas planificadas para el año, su ejecución y sus hallazgos.
                            Las no conformidades se tratan en el módulo de No Conformidades.
                        </p>

                        <div class="flex items-center gap-4">
                            <div class="text-right">
                                <p class="text-2xl font-semibold text-gray-900">{{ $done }} <span class="text-base font-normal text-gray-500">de {{ $planned }}</span></p>
                                <p class="text-xs text-gray-500">auditorías realizadas</p>
                            </div>

                            <form method="GET" action="{{ route('quality.audits.index') }}">
                                <select name="year" onchange="this.form.submit()" class="text-sm rounded-md border-gray-300">
                                    @foreach ($years as $option)
                                        <option value="{{ $option }}" @selected($option == $year)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left border-b bg-gray-50">
                                    <th class="py-2 px-3">Código</th>
                                    <th class="py-2 px-3">Fecha programada</th>
                                    <th class="py-2 px-3">Alcance</th>
                                    <th class="py-2 px-3">Auditor</th>
                                    <th class="py-2 px-3">Estado</th>
                                    <th class="py-2 px-3">Hallazgos</th>
                                    <th class="py-2 px-3"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($audits as $audit)
                                    <tr class="border-b hover:bg-gray-50 align-top">
                                        <td class="py-2 px-3">
                                            <a href="{{ route('quality.audits.show', $audit) }}" class="font-mono text-indigo-600 hover:underline">{{ $audit->code }}</a>
                                        </td>
                                        <td class="py-2 px-3 text-gray-600 whitespace-nowrap">{{ $audit->planned_date->format('d-m-Y') }}</td>
                                        <td class="py-2 px-3">
                                            <div class="text-gray-900">{{ $audit->scope }}</div>
                                            @if ($audit->audited_area)
                                                <div class="text-xs text-gray-500">{{ $audit->audited_area }}</div>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3 text-gray-600">{{ $audit->auditor }}</td>
                                        <td class="py-2 px-3 whitespace-nowrap">
                                            <x-ui.badge :tone="$audit->statusTone()">{{ $audit->statusLabel() }}</x-ui.badge>
                                            @if ($audit->isOverdue())
                                                <div class="text-xs text-amber-700 mt-1">Atrasada</div>
                                            @elseif ($audit->executed_at)
                                                <div class="text-xs text-gray-500 mt-1">{{ $audit->executed_at->format('d-m-Y') }}</div>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3 text-gray-600 whitespace-nowrap">
                                            {{ $audit->findings_count }}
                                            @if ($audit->nc_count)
                                                <span class="text-red-600">({{ $audit->nc_count }} NC)</span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3 text-right whitespace-nowrap">
                                            <x-ui.row-actions>
                                                <x-ui.row-actions.link :href="route('quality.audits.show', $audit)">Ver y registrar hallazgos</x-ui.row-actions.link>
                                                <x-ui.row-actions.link :href="route('quality.audits.edit', $audit)">Editar</x-ui.row-actions.link>
                                                <x-ui.row-actions.divider />
                                                <x-ui.row-actions.item :action="route('quality.audits.destroy', $audit)" method="DELETE" danger confirm="¿Eliminar esta auditoría y sus hallazgos?">Eliminar</x-ui.row-actions.item>
                                            </x-ui.row-actions>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-6 text-center text-gray-500">No hay auditorías programadas para {{ $year }}.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
