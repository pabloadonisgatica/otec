@php
    $editing = $property->exists;
    $input = 'mt-1 w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500';
    $date = fn ($field) => old($field, optional($property->{$field})->format('Y-m-d'));
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $editing ? 'Editar bien del cliente' : 'Registrar bien del cliente' }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <x-breadcrumb :items="[
                ['label' => 'Ver Norma', 'url' => route('quality.norm.index')],
                ['label' => 'Bienes de Propiedad del Cliente', 'url' => route('quality.client-properties.index')],
                ['label' => $editing ? 'Editar' : 'Nuevo'],
            ]" />

            <form method="POST"
                  action="{{ $editing ? route('quality.client-properties.update', $property) : route('quality.client-properties.store') }}"
                  x-data="{ status: @js(old('status', $property->status)) }">
                @csrf
                @if ($editing) @method('PUT') @endif

                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-6">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">Recepción</h3>
                        <p class="text-xs text-gray-500">Qué entregó el cliente, cuándo y en qué estado.</p>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium">Empresa</label>
                                <select name="company_id" required class="{{ $input }}">
                                    <option value="">Selecciona una empresa</option>
                                    @foreach ($companies as $company)
                                        <option value="{{ $company->id }}" @selected(old('company_id', $property->company_id) == $company->id)>{{ $company->name }}</option>
                                    @endforeach
                                </select>
                                @error('company_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium">Ejecución <span class="text-gray-400 font-normal">(opcional)</span></label>
                                <select name="execution_id" class="{{ $input }}">
                                    <option value="">No asociada a una ejecución</option>
                                    @foreach ($executions as $execution)
                                        <option value="{{ $execution->id }}" @selected(old('execution_id', $property->execution_id) == $execution->id)>
                                            {{ $execution->internal_code }} · {{ $execution->course_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('execution_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium">Descripción del bien</label>
                                <input type="text" name="description" required maxlength="255"
                                       value="{{ old('description', $property->description) }}"
                                       placeholder="Ej: Notebooks para la sala, nómina de participantes" class="{{ $input }}">
                                @error('description') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium">Tipo</label>
                                <select name="category" required class="{{ $input }}">
                                    @foreach (\App\Models\ClientProperty::CATEGORIES as $value => $label)
                                        <option value="{{ $value }}" @selected(old('category', $property->category) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium">Cantidad</label>
                                <input type="number" name="quantity" min="1" value="{{ old('quantity', $property->quantity) }}" class="{{ $input }}">
                                @error('quantity') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium">Fecha de recepción</label>
                                <input type="date" name="received_at" required value="{{ $date('received_at') }}" class="{{ $input }}">
                                @error('received_at') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium">Responsable en la OTEC</label>
                                <input type="text" name="responsible" value="{{ old('responsible', $property->responsible) }}" class="{{ $input }}">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">Estado al recibirlo</label>
                            <textarea name="received_condition" rows="2" class="{{ $input }}"
                                      placeholder="Ej: 10 equipos funcionando, uno con la pantalla rayada">{{ old('received_condition', $property->received_condition) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">Estado actual</h3>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="flex flex-wrap gap-4">
                            @foreach (\App\Models\ClientProperty::STATUSES as $value => [$label])
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="radio" name="status" value="{{ $value }}" x-model="status" class="text-indigo-600">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>

                        <div x-show="status === 'returned'" x-cloak class="max-w-xs">
                            <label class="block text-sm font-medium">Fecha de devolución</label>
                            <input type="date" name="returned_at" value="{{ $date('returned_at') }}" class="{{ $input }}">
                            @error('returned_at') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div x-show="status === 'incident'" x-cloak class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium">Qué pasó</label>
                                <textarea name="incident" rows="3" class="{{ $input }}"
                                          placeholder="Describe la pérdida o el daño y qué se hizo">{{ old('incident', $property->incident) }}</textarea>
                                @error('incident') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="max-w-xs">
                                <label class="block text-sm font-medium">Fecha en que se informó al cliente</label>
                                <input type="date" name="client_notified_at" value="{{ $date('client_notified_at') }}" class="{{ $input }}">
                                <p class="text-xs text-gray-500 mt-1">La norma exige informar al cliente.</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">Observaciones</label>
                            <textarea name="observations" rows="2" class="{{ $input }}">{{ old('observations', $property->observations) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3 mt-6">
                    <button class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-500">
                        {{ $editing ? 'Guardar cambios' : 'Registrar' }}
                    </button>
                    <a href="{{ route('quality.client-properties.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
