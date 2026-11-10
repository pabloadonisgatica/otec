<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Bienes de Propiedad del Cliente</h2>

            <a href="{{ route('quality.client-properties.create') }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-500">
                Registrar bien
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <x-breadcrumb :items="[
                ['label' => 'Ver Norma', 'url' => route('quality.norm.index')],
                ['label' => 'Bienes de Propiedad del Cliente'],
            ]" />

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="p-6">

                    <p class="text-sm text-gray-500 mb-6">
                        NCh 2728 · 7.5 — Equipos, materiales, documentos, datos personales o instalaciones que la empresa
                        cliente entrega a la OTEC. Si algo se pierde o se daña, se registra y se informa al cliente.
                    </p>

                    <form method="GET" action="{{ route('quality.client-properties.index') }}"
                          class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 pb-6 border-b border-gray-200">
                        <input type="hidden" name="status" value="{{ $status }}">

                        <div class="md:col-span-2">
                            <label class="block text-xs text-gray-500">Buscar</label>
                            <input type="text" name="q" value="{{ $search }}" placeholder="Descripción o responsable"
                                   class="mt-1 w-full text-sm rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-xs text-gray-500">Empresa</label>
                            <select name="company_id" class="mt-1 w-full text-sm rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Todas</option>
                                @foreach ($companies as $company)
                                    <option value="{{ $company->id }}" @selected($companyId == $company->id)>{{ $company->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-end gap-2">
                            <button class="px-4 py-2 rounded-md bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest hover:bg-gray-700">Buscar</button>
                            <a href="{{ route('quality.client-properties.index') }}" class="px-4 py-2 rounded-md border border-gray-300 text-gray-600 text-xs hover:bg-gray-50">Limpiar</a>
                        </div>
                    </form>

                    <div class="flex flex-wrap gap-2 mb-4">
                        @foreach (['' => 'Todos'] + collect(\App\Models\ClientProperty::STATUSES)->map(fn ($s) => $s[0])->all() as $value => $label)
                            <a href="{{ route('quality.client-properties.index', array_filter(['status' => $value, 'q' => $search, 'company_id' => $companyId])) }}"
                               class="px-3 py-1.5 rounded-full text-xs font-medium {{ $status === (string) $value ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left border-b bg-gray-50">
                                    <th class="py-2 px-3">Recepción</th>
                                    <th class="py-2 px-3">Empresa</th>
                                    <th class="py-2 px-3">Bien</th>
                                    <th class="py-2 px-3">Ejecución</th>
                                    <th class="py-2 px-3">Responsable</th>
                                    <th class="py-2 px-3">Estado</th>
                                    <th class="py-2 px-3"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($properties as $property)
                                    <tr class="border-b hover:bg-gray-50 align-top">
                                        <td class="py-2 px-3 text-gray-600 whitespace-nowrap">{{ $property->received_at->format('d-m-Y') }}</td>
                                        <td class="py-2 px-3">{{ $property->company?->name ?? '—' }}</td>
                                        <td class="py-2 px-3">
                                            <div class="font-medium text-gray-900">
                                                {{ $property->description }}{{ $property->quantity ? ' (' . $property->quantity . ')' : '' }}
                                            </div>
                                            <div class="text-xs text-gray-500">{{ $property->categoryLabel() }}</div>
                                        </td>
                                        <td class="py-2 px-3 text-gray-600">{{ $property->execution?->internal_code ?? '—' }}</td>
                                        <td class="py-2 px-3 text-gray-600">{{ $property->responsible ?: '—' }}</td>
                                        <td class="py-2 px-3 whitespace-nowrap">
                                            <x-ui.badge :tone="$property->statusTone()">{{ $property->statusLabel() }}</x-ui.badge>
                                            @if ($property->status === 'returned' && $property->returned_at)
                                                <div class="text-xs text-gray-500 mt-1">{{ $property->returned_at->format('d-m-Y') }}</div>
                                            @elseif ($property->status === 'incident')
                                                <div class="text-xs mt-1 {{ $property->client_notified_at ? 'text-gray-500' : 'text-red-600' }}">
                                                    {{ $property->client_notified_at ? 'Informado ' . $property->client_notified_at->format('d-m-Y') : 'Falta informar al cliente' }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3 text-right whitespace-nowrap">
                                            <x-ui.row-actions>
                                                <x-ui.row-actions.link :href="route('quality.client-properties.edit', $property)">Editar</x-ui.row-actions.link>
                                                <x-ui.row-actions.divider />
                                                <x-ui.row-actions.item :action="route('quality.client-properties.destroy', $property)" method="DELETE" danger confirm="¿Eliminar este registro?">Eliminar</x-ui.row-actions.item>
                                            </x-ui.row-actions>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-6 text-center text-gray-500">No hay bienes registrados.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $properties->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
