@php
    $editing = $equipment->exists;
    $input = 'mt-1 w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500';
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $editing ? 'Editar equipo ' . $equipment->code : 'Nuevo equipo' }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <x-breadcrumb :items="[
                ['label' => 'Ver Norma', 'url' => route('quality.norm.index')],
                ['label' => 'Control de Equipos', 'url' => route('quality.equipment.index')],
                ['label' => $editing ? 'Editar' : 'Nuevo'],
            ]" />

            <form method="POST" enctype="multipart/form-data"
                  action="{{ $editing ? route('quality.equipment.update', $equipment) : route('quality.equipment.store') }}"
                  x-data="{
                      requires: @js((bool) old('requires_calibration', $equipment->requires_calibration)),
                      last: @js(old('last_calibration_at', $equipment->last_calibration_at?->format('Y-m-d'))),
                      months: @js(old('calibration_frequency_months', $equipment->calibration_frequency_months)),
                      next: @js(old('next_calibration_at', $equipment->next_calibration_at?->format('Y-m-d'))),
                      // Próxima = última + frecuencia; se puede cambiar a mano después.
                      recalc() {
                          if (! this.last || ! this.months) return;
                          const date = new Date(this.last + 'T12:00:00');
                          date.setMonth(date.getMonth() + Number(this.months));
                          this.next = date.toISOString().slice(0, 10);
                      },
                  }">
                @csrf
                @if ($editing) @method('PUT') @endif

                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-6">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">Identificación</h3>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-sm font-medium">Código</label>
                                <input type="text" name="code" required maxlength="30" value="{{ old('code', $equipment->code) }}"
                                       placeholder="EQ-001" class="{{ $input }}">
                                @error('code') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-sm font-medium">Nombre</label>
                                <input type="text" name="name" required value="{{ old('name', $equipment->name) }}"
                                       placeholder="Ej: Balanza digital, multímetro, simulador de RCP" class="{{ $input }}">
                                @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium">Marca y modelo</label>
                                <input type="text" name="brand_model" value="{{ old('brand_model', $equipment->brand_model) }}" class="{{ $input }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium">N° de serie</label>
                                <input type="text" name="serial_number" value="{{ old('serial_number', $equipment->serial_number) }}" class="{{ $input }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium">Ubicación</label>
                                <input type="text" name="location" value="{{ old('location', $equipment->location) }}" class="{{ $input }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium">Responsable</label>
                                <input type="text" name="responsible" value="{{ old('responsible', $equipment->responsible) }}" class="{{ $input }}">
                            </div>
                        </div>

                        <div class="max-w-xs">
                            <label class="block text-sm font-medium">Estado</label>
                            <select name="status" class="{{ $input }}">
                                @foreach (\App\Models\Equipment::STATUSES as $value => [$label])
                                    <option value="{{ $value }}" @selected(old('status', $equipment->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">Calibración</h3>
                    </div>

                    <div class="p-6 space-y-4">
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input type="hidden" name="requires_calibration" value="0">
                            <input type="checkbox" name="requires_calibration" value="1" x-model="requires" class="rounded text-indigo-600">
                            Requiere calibración o verificación periódica
                        </label>

                        <div x-show="requires" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium">Frecuencia (meses)</label>
                                <input type="number" name="calibration_frequency_months" min="1" max="120"
                                       x-model="months" @change="recalc()" class="{{ $input }}">
                                @error('calibration_frequency_months') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium">Última calibración</label>
                                <input type="date" name="last_calibration_at" x-model="last" @change="recalc()" class="{{ $input }}">
                                @error('last_calibration_at') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium">Próxima calibración</label>
                                <input type="date" name="next_calibration_at" x-model="next" class="{{ $input }}">
                                <p class="text-xs text-gray-500 mt-1">Se calcula sola; puedes cambiarla.</p>
                            </div>
                        </div>

                        <div x-show="requires" x-cloak>
                            <label class="block text-sm font-medium">Certificado de la última calibración (PDF o imagen)</label>
                            <input type="file" name="certificate" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block text-sm">
                            @if ($equipment->certificate_path)
                                <p class="text-xs text-gray-500 mt-1">
                                    Actual: <a href="{{ route('quality.equipment.certificate', $equipment) }}" class="text-indigo-600 hover:underline">{{ $equipment->certificate_name }}</a>.
                                    Si subes otro, lo reemplaza.
                                </p>
                            @endif
                            @error('certificate') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium">Observaciones</label>
                            <textarea name="observations" rows="2" class="{{ $input }}">{{ old('observations', $equipment->observations) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3 mt-6">
                    <button class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-500">
                        {{ $editing ? 'Guardar cambios' : 'Registrar' }}
                    </button>
                    <a href="{{ route('quality.equipment.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
