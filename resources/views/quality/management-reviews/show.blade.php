@php use App\Models\ManagementReview; @endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Revisión por la Dirección {{ $review->code }}</h2>

            <div class="flex gap-2">
                <a href="{{ route('quality.management-reviews.pdf', $review) }}" target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-500">
                    Descargar acta (PDF)
                </a>
                <a href="{{ route('quality.management-reviews.edit', $review) }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-gray-50">
                    Editar
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <x-breadcrumb :items="[
                ['label' => 'Ver Norma', 'url' => route('quality.norm.index')],
                ['label' => 'Revisión por la Dirección', 'url' => route('quality.management-reviews.index')],
                ['label' => $review->code],
            ]" />

            <div class="bg-white shadow-sm sm:rounded-lg p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="text-xs text-gray-500">Fecha</p>
                    <p class="mt-1 text-gray-900">{{ $review->review_date->format('d-m-Y') }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Período revisado</p>
                    <p class="mt-1 text-gray-900">{{ $review->period_from->format('d-m-Y') }} al {{ $review->period_to->format('d-m-Y') }}</p>
                </div>
                <div class="md:col-span-3">
                    <p class="text-xs text-gray-500">Participantes</p>
                    <p class="mt-1 text-gray-900 whitespace-pre-line">{{ $review->attendees }}</p>
                </div>
            </div>

            <section class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="font-semibold text-gray-800">Indicadores del período</h3>
                    <p class="text-xs text-gray-500">Calculados al guardar el acta.</p>
                </div>
                <div class="p-6 space-y-5">
                    @foreach ($review->indicators ?? [] as $group => $kpis)
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $group }}</p>
                            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach ($kpis as $kpi)
                                    <div class="rounded-md border border-gray-200 p-3">
                                        <dt class="text-xs text-gray-600">{{ $kpi['label'] }}</dt>
                                        <dd class="mt-1 text-xl font-semibold text-gray-900">{{ $kpi['value'] }}</dd>
                                        @if ($kpi['detail']) <dd class="text-xs text-gray-500">{{ $kpi['detail'] }}</dd> @endif
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endforeach
                </div>
            </section>

            @foreach (['Información de entrada' => [ManagementReview::INPUTS, $review->inputs ?? []], 'Resultados de la revisión' => [ManagementReview::OUTPUTS, $review->outputs ?? []]] as $title => [$labels, $values])
                <section class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">{{ $title }}</h3>
                    </div>
                    <div class="p-6 space-y-4 text-sm">
                        @forelse (array_intersect_key($labels, $values) as $key => $label)
                            <div>
                                <p class="font-medium text-gray-800">{{ $label }}</p>
                                <p class="mt-1 text-gray-700 whitespace-pre-line">{{ $values[$key] }}</p>
                            </div>
                        @empty
                            <p class="text-gray-500">Sin información registrada.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach

            <section class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="font-semibold text-gray-800">Acciones acordadas</h3>
                </div>
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left border-b bg-gray-50">
                            <th class="py-2 px-6">Acción</th>
                            <th class="py-2 px-3">Responsable</th>
                            <th class="py-2 px-3">Plazo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($review->actions ?? [] as $action)
                            <tr class="border-b">
                                <td class="py-2 px-6">{{ $action['action'] }}</td>
                                <td class="py-2 px-3 text-gray-600">{{ $action['responsible'] ?: '—' }}</td>
                                <td class="py-2 px-3 text-gray-600 whitespace-nowrap">{{ ! empty($action['due_date']) ? \Illuminate\Support\Carbon::parse($action['due_date'])->format('d-m-Y') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-6 text-center text-gray-500">Sin acciones acordadas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
