<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Control de Equipos de Seguimiento y Medición</h2>

            <a href="{{ route('quality.equipment.create') }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-500">
                Nuevo equipo
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <x-breadcrumb :items="[
                ['label' => 'Ver Norma', 'url' => route('quality.norm.index')],
                ['label' => 'Control de Equipos'],
            ]" />

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="p-6">

                    <p class="text-sm text-gray-500 mb-6">
                        NCh 2728 · 7.6 — Instrumentos usados para medir o evaluar (balanzas, multímetros, simuladores, etc.)
                        y el control de su calibración. Se avisa {{ \App\Models\Equipment::WARNING_DAYS }} días antes del vencimiento.
                    </p>

                    <form method="GET" action="{{ route('quality.equipment.index') }}"
                          class="flex flex-wrap items-end gap-3 mb-6 pb-6 border-b border-gray-200">
                        <input type="hidden" name="calibration" value="{{ $calibration }}">
                        <div class="w-full md:w-80">
                            <label class="block text-xs text-gray-500">Buscar</label>
                            <input type="text" name="q" value="{{ $search }}" placeholder="Código, nombre o N° de serie"
                                   class="mt-1 w-full text-sm rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <button class="px-4 py-2 rounded-md bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest hover:bg-gray-700">Buscar</button>
                        <a href="{{ route('quality.equipment.index') }}" class="px-4 py-2 rounded-md border border-gray-300 text-gray-600 text-xs hover:bg-gray-50">Limpiar</a>
                    </form>

                    <div class="flex flex-wrap gap-2 mb-4">
                        @foreach (['' => 'Todos', 'expired' => 'Calibración vencida', 'soon' => 'Por vencer'] as $value => $label)
                            <a href="{{ route('quality.equipment.index', array_filter(['calibration' => $value, 'q' => $search])) }}"
                               class="px-3 py-1.5 rounded-full text-xs font-medium {{ $calibration === (string) $value ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left border-b bg-gray-50">
                                    <th class="py-2 px-3">Código</th>
                                    <th class="py-2 px-3">Equipo</th>
                                    <th class="py-2 px-3">Ubicación</th>
                                    <th class="py-2 px-3">Estado</th>
                                    <th class="py-2 px-3">Última calibración</th>
                                    <th class="py-2 px-3">Próxima calibración</th>
                                    <th class="py-2 px-3"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($equipment as $item)
                                    @php [$calibrationLabel, $calibrationTone] = $item->calibrationState(); @endphp
                                    <tr class="border-b hover:bg-gray-50 align-top">
                                        <td class="py-2 px-3 font-mono text-gray-700 whitespace-nowrap">{{ $item->code }}</td>
                                        <td class="py-2 px-3">
                                            <div class="font-medium text-gray-900">{{ $item->name }}</div>
                                            <div class="text-xs text-gray-500">
                                                {{ collect([$item->brand_model, $item->serial_number ? 'N° serie ' . $item->serial_number : null])->filter()->join(' · ') ?: '—' }}
                                            </div>
                                        </td>
                                        <td class="py-2 px-3 text-gray-600">{{ $item->location ?: '—' }}</td>
                                        <td class="py-2 px-3"><x-ui.badge :tone="$item->statusTone()">{{ $item->statusLabel() }}</x-ui.badge></td>
                                        <td class="py-2 px-3 text-gray-600 whitespace-nowrap">{{ $item->last_calibration_at?->format('d-m-Y') ?? '—' }}</td>
                                        <td class="py-2 px-3 whitespace-nowrap">
                                            <div class="text-gray-600">{{ $item->next_calibration_at?->format('d-m-Y') ?? '—' }}</div>
                                            <x-ui.badge :tone="$calibrationTone" class="mt-1">{{ $calibrationLabel }}</x-ui.badge>
                                        </td>
                                        <td class="py-2 px-3 text-right whitespace-nowrap">
                                            <x-ui.row-actions>
                                                <x-ui.row-actions.link :href="route('quality.equipment.edit', $item)">Editar</x-ui.row-actions.link>
                                                @if ($item->certificate_path)
                                                    <x-ui.row-actions.link :href="route('quality.equipment.certificate', $item)">Descargar certificado</x-ui.row-actions.link>
                                                @endif
                                                <x-ui.row-actions.divider />
                                                <x-ui.row-actions.item :action="route('quality.equipment.destroy', $item)" method="DELETE" danger confirm="¿Eliminar este equipo?">Eliminar</x-ui.row-actions.item>
                                            </x-ui.row-actions>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-6 text-center text-gray-500">No hay equipos registrados.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $equipment->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
