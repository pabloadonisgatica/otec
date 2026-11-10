@php
    use App\Models\ManagementReview;

    $editing = $review->exists;
    $input = 'mt-1 w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500';
    $actions = old('actions', $review->actions ?: []);
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $editing ? 'Editar acta ' . $review->code : 'Nueva Revisión por la Dirección' }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <x-breadcrumb :items="[
                ['label' => 'Ver Norma', 'url' => route('quality.norm.index')],
                ['label' => 'Revisión por la Dirección', 'url' => route('quality.management-reviews.index')],
                ['label' => $editing ? 'Editar' : 'Nueva'],
            ]" />

            <form method="POST"
                  action="{{ $editing ? route('quality.management-reviews.update', $review) : route('quality.management-reviews.store') }}"
                  x-data="{
                      actions: @js(array_values($actions)),
                      add() { this.actions.push({ action: '', responsible: '', due_date: '' }); },
                  }"
                  x-init="if (! actions.length) add()">
                @csrf
                @if ($editing) @method('PUT') @endif

                {{-- Datos generales --}}
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-6">
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium">Fecha de la revisión</label>
                                <input type="date" name="review_date" required value="{{ old('review_date', $review->review_date?->format('Y-m-d')) }}" class="{{ $input }}">
                                @error('review_date') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium">Período revisado: desde</label>
                                <input type="date" name="period_from" required value="{{ old('period_from', $review->period_from?->format('Y-m-d')) }}" class="{{ $input }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium">Hasta</label>
                                <input type="date" name="period_to" required value="{{ old('period_to', $review->period_to?->format('Y-m-d')) }}" class="{{ $input }}">
                                @error('period_to') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <p class="text-xs text-gray-500">
                            Al guardar, el acta incluye los <a href="{{ route('quality.indicators.index') }}" target="_blank" class="text-indigo-600 hover:underline">indicadores</a>
                            de este período, calculados en ese momento.
                        </p>

                        <div>
                            <label class="block text-sm font-medium">Participantes</label>
                            <textarea name="attendees" rows="2" required class="{{ $input }}"
                                      placeholder="Nombre y cargo de cada participante">{{ old('attendees', $review->attendees) }}</textarea>
                            @error('attendees') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Entradas 5.6.2 --}}
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-6">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">Información de entrada</h3>
                        <p class="text-xs text-gray-500">NCh 2728 · 5.6.2. Completa lo que se revisó; lo que quede vacío no aparece en el acta.</p>
                    </div>
                    <div class="p-6 space-y-4">
                        @if ($previous && ! empty($previous->actions))
                            <div class="rounded-md border border-indigo-100 bg-indigo-50/50 p-4 text-sm">
                                <p class="font-medium text-gray-800">Acciones acordadas en {{ $previous->code }} ({{ $previous->review_date->format('d-m-Y') }})</p>
                                <ul class="mt-2 list-disc list-inside text-gray-700 space-y-0.5">
                                    @foreach ($previous->actions as $action)
                                        <li>{{ $action['action'] }}@if (! empty($action['responsible'])) · {{ $action['responsible'] }}@endif</li>
                                    @endforeach
                                </ul>
                                <p class="mt-2 text-xs text-gray-500">Comenta su estado en "Seguimiento de revisiones anteriores".</p>
                            </div>
                        @endif

                        @foreach (ManagementReview::INPUTS as $key => $label)
                            <div>
                                <label class="block text-sm font-medium">{{ $label }}</label>
                                <textarea name="inputs[{{ $key }}]" rows="2" class="{{ $input }}">{{ old("inputs.$key", $review->inputs[$key] ?? '') }}</textarea>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Salidas 5.6.3 --}}
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-6">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">Resultados de la revisión</h3>
                        <p class="text-xs text-gray-500">NCh 2728 · 5.6.3. Decisiones tomadas.</p>
                    </div>
                    <div class="p-6 space-y-4">
                        @foreach (ManagementReview::OUTPUTS as $key => $label)
                            <div>
                                <label class="block text-sm font-medium">{{ $label }}</label>
                                <textarea name="outputs[{{ $key }}]" rows="2" class="{{ $input }}">{{ old("outputs.$key", $review->outputs[$key] ?? '') }}</textarea>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Acciones --}}
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">Acciones acordadas</h3>
                    </div>
                    <div class="p-6 space-y-3">
                        <template x-for="(row, index) in actions" :key="index">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-start">
                                <input type="text" :name="`actions[${index}][action]`" x-model="row.action" placeholder="Acción"
                                       class="md:col-span-6 rounded-md border-gray-300 text-sm">
                                <input type="text" :name="`actions[${index}][responsible]`" x-model="row.responsible" placeholder="Responsable"
                                       class="md:col-span-3 rounded-md border-gray-300 text-sm">
                                <input type="date" :name="`actions[${index}][due_date]`" x-model="row.due_date"
                                       class="md:col-span-2 rounded-md border-gray-300 text-sm">
                                <button type="button" @click="actions.splice(index, 1)" class="md:col-span-1 text-xs text-red-600 hover:underline py-2">Quitar</button>
                            </div>
                        </template>
                        <button type="button" @click="add()" class="text-sm text-indigo-600 hover:underline">+ Agregar acción</button>
                        @error('actions.*') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center gap-3 mt-6">
                    <button class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-500">
                        {{ $editing ? 'Guardar cambios' : 'Guardar acta' }}
                    </button>
                    <a href="{{ $editing ? route('quality.management-reviews.show', $review) : route('quality.management-reviews.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
