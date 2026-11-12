{{--
    Selector de tipo de encuesta para "Nueva encuesta". Escala a muchas
    opciones: búsqueda, filtro por grupo y lista con desplazamiento.

    Cada opción fija el tipo y, según corresponda, la plantilla de satisfacción
    (survey_template_id) o la encuesta libre de origen (from_template_id).
    Vive dentro del x-data del formulario (usa type y surveyTemplate).
--}}
@php
    $counts = $options->countBy('group');
    $badgeTones = ['start' => 'new', 'satisfaction' => 'success', 'instrument' => 'info', 'saved' => 'attention'];
    $searchIndex = $options->mapWithKeys(fn ($o) => [$o['key'] => mb_strtolower($o['title'] . ' ' . $o['description'] . ' ' . $o['badge'])]);
@endphp

<div class="mt-4"
     x-data="{
         query: '',
         group: 'all',
         selected: @js($selectedKey),
         fromTemplate: '',
         options: @js($options->keyBy('key')),
         index: @js($searchIndex),
         normalize(text) { return text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); },
         visible(key) {
             const option = this.options[key];
             if (this.group !== 'all' && option.group !== this.group) return false;
             const terms = this.normalize(this.query).split(/\s+/).filter(Boolean);
             const text = this.normalize(this.index[key]);
             return terms.every(term => text.includes(term));
         },
         visibleIn(group) { return Object.keys(this.options).some(key => this.options[key].group === group && this.visible(key)); },
         get anyVisible() { return Object.keys(this.options).some(key => this.visible(key)); },
         choose(key) {
             const option = this.options[key];
             this.selected = key;
             // type y surveyTemplate son del formulario (x-data padre).
             this.type = option.type;
             this.surveyTemplate = option.survey_template_id ? String(option.survey_template_id) : '';
             this.fromTemplate = option.from_template_id ? String(option.from_template_id) : '';
             this.$dispatch('questionnaire-option', option);
         },
     }"
     x-init="if (selected && options[selected]) choose(selected)">

    <input type="hidden" name="catalog_key" :value="selected">
    <input type="hidden" name="type" :value="type">
    <input type="hidden" name="from_template_id" :value="fromTemplate" :disabled="! fromTemplate">

    {{-- Búsqueda y filtros --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
            </svg>
            <input type="search" x-model="query" placeholder="Buscar tipo o plantilla…" aria-label="Buscar tipo o plantilla"
                   @keydown.enter.prevent
                   class="w-full rounded-md border-gray-300 pl-9 text-sm">
        </div>

        <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Filtrar por grupo">
            @foreach (['all' => 'Todas'] + $groups as $value => $label)
                @php $count = $value === 'all' ? $options->count() : ($counts[$value] ?? 0); @endphp
                <button type="button" role="tab" @click="group = '{{ $value }}'"
                        :aria-selected="group === '{{ $value }}'"
                        :class="group === '{{ $value }}' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                        class="rounded-full px-3 py-1 text-xs font-medium transition">
                    {{ $label }} <span class="opacity-70">{{ $count }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Opciones --}}
    <div class="mt-4 space-y-5" role="radiogroup" aria-label="Tipo de encuesta">
        @foreach ($groups as $groupKey => $groupLabel)
            @php $groupOptions = $options->where('group', $groupKey); @endphp

            <section x-show="visibleIn('{{ $groupKey }}') || (group === '{{ $groupKey }}' && ! query)">
                <h4 class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500"
                    x-show="group === 'all'">{{ $groupLabel }}</h4>

                @if ($groupOptions->isEmpty())
                    <p class="rounded-lg border border-dashed border-gray-200 p-4 text-xs text-gray-500">
                        @if ($groupKey === 'saved')
                            Todavía no hay plantillas. Al crear o editar una encuesta libre, marca «Guardar como plantilla» y aparecerá aquí.
                        @else
                            Sin opciones.
                        @endif
                    </p>
                @endif

                <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                    @foreach ($groupOptions as $option)
                        <label x-show="visible('{{ $option['key'] }}')"
                               class="relative flex cursor-pointer gap-3 rounded-lg border p-3 transition focus-within:ring-2 focus-within:ring-indigo-500"
                               :class="selected === '{{ $option['key'] }}' ? 'border-indigo-600 bg-indigo-50' : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50'">
                            <input type="radio" name="catalog_option" value="{{ $option['key'] }}" class="sr-only"
                                   :checked="selected === '{{ $option['key'] }}'"
                                   @change="choose('{{ $option['key'] }}')">
                            <span class="min-w-0 flex-1">
                                <span class="flex items-start justify-between gap-2">
                                    <span class="text-sm font-medium text-gray-900">{{ $option['title'] }}</span>
                                    <x-ui.badge :tone="$badgeTones[$option['group']] ?? 'info'" class="shrink-0">{{ $option['badge'] }}</x-ui.badge>
                                </span>
                                <span class="mt-1 block text-xs text-gray-500 line-clamp-2">{{ $option['description'] }}</span>
                            </span>
                            <svg x-show="selected === '{{ $option['key'] }}'" x-cloak class="absolute -right-1.5 -top-1.5 h-5 w-5 rounded-full bg-indigo-600 p-0.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                            </svg>
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach

        <p x-show="! anyVisible && query" x-cloak class="py-6 text-center text-sm text-gray-500">
            Ninguna opción coincide con «<span x-text="query"></span>».
        </p>
    </div>

    @error('type') <p class="mt-2 text-sm text-red-600">Elige un tipo de encuesta.</p> @enderror
</div>
