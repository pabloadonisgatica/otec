<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Revisión por la Dirección</h2>

            <a href="{{ route('quality.management-reviews.create') }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-500">
                Nueva revisión
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <x-breadcrumb :items="[
                ['label' => 'Ver Norma', 'url' => route('quality.norm.index')],
                ['label' => 'Revisión por la Dirección'],
            ]" />

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="p-6">
                    <p class="text-sm text-gray-500 mb-6">
                        NCh 2728 · 5.6 y 8.0 — Acta de la revisión del sistema de calidad: antecedentes, indicadores del período,
                        decisiones y acciones acordadas.
                    </p>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left border-b bg-gray-50">
                                    <th class="py-2 px-3">Código</th>
                                    <th class="py-2 px-3">Fecha</th>
                                    <th class="py-2 px-3">Período revisado</th>
                                    <th class="py-2 px-3 text-right">Acciones acordadas</th>
                                    <th class="py-2 px-3"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($reviews as $review)
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="py-2 px-3">
                                            <a href="{{ route('quality.management-reviews.show', $review) }}" class="font-mono text-indigo-600 hover:underline">{{ $review->code }}</a>
                                        </td>
                                        <td class="py-2 px-3 text-gray-600 whitespace-nowrap">{{ $review->review_date->format('d-m-Y') }}</td>
                                        <td class="py-2 px-3 text-gray-600 whitespace-nowrap">{{ $review->period_from->format('d-m-Y') }} al {{ $review->period_to->format('d-m-Y') }}</td>
                                        <td class="py-2 px-3 text-right tabular-nums">{{ count($review->actions ?? []) }}</td>
                                        <td class="py-2 px-3 text-right whitespace-nowrap">
                                            <x-ui.row-actions>
                                                <x-ui.row-actions.link :href="route('quality.management-reviews.show', $review)">Ver</x-ui.row-actions.link>
                                                <x-ui.row-actions.link :href="route('quality.management-reviews.pdf', $review)" target="_blank">Descargar acta (PDF)</x-ui.row-actions.link>
                                                <x-ui.row-actions.link :href="route('quality.management-reviews.edit', $review)">Editar</x-ui.row-actions.link>
                                                <x-ui.row-actions.divider />
                                                <x-ui.row-actions.item :action="route('quality.management-reviews.destroy', $review)" method="DELETE" danger confirm="¿Eliminar esta acta?">Eliminar</x-ui.row-actions.item>
                                            </x-ui.row-actions>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-gray-500">No hay revisiones registradas.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $reviews->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
