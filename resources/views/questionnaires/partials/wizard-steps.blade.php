{{--
    Pasos de "Nueva encuesta". Las libres (desde cero o desde una plantilla)
    tienen un tercer paso: las preguntas. Los pasos se pueden recorrer haciendo clic.

    Antes de crear (formulario Alpine): ['alpine' => true] — usa step, type, chosen, back() y next().
    Ya creada (datos o preguntas):     ['current' => 2|3, 'questionnaire' => $questionnaire].
      El paso 1 queda completo y bloqueado: el tipo no se cambia después de crear.
--}}
@php
    $alpine = $alpine ?? false;
    $current = $current ?? 1;
    $steps = [1 => 'Tipo de encuesta', 2 => 'Datos de la encuesta', 3 => 'Preguntas'];
    $circle = ['done' => 'bg-indigo-600 text-white', 'current' => 'border-2 border-indigo-600 text-indigo-700', 'next' => 'border border-gray-300 text-gray-400'];
    $links = $alpine ? [] : [
        2 => route('questionnaires.edit', [$questionnaire, 'nuevo' => 1]),
        3 => route('questionnaires.builder.edit', [$questionnaire, 'nuevo' => 1]),
    ];
@endphp

<nav aria-label="Pasos para crear la encuesta" class="mb-6">
    <ol class="flex flex-wrap items-center gap-x-3 gap-y-2 text-sm">
        @foreach ($steps as $number => $label)
            @php
                $state = $number < $current ? 'done' : ($number === $current ? 'current' : 'next');
                $tag = $alpine ? 'button' : (isset($links[$number]) && $number !== $current ? 'a' : 'span');
            @endphp
            <li class="flex items-center gap-3" @if ($alpine && $number === 3) x-show="type === 'custom'" x-cloak @endif>
                @if ($number > 1)
                    <span class="h-px w-6 bg-gray-300" aria-hidden="true"></span>
                @endif

                <{{ $tag }}
                    @if ($tag === 'a') href="{{ $links[$number] }}" @endif
                    @if ($tag === 'button') type="button" @endif
                    @if ($alpine)
                        @if ($number === 1) @click="back()"
                        @elseif ($number === 2) @click="chosen && next()" :disabled="! chosen"
                        @else disabled title="Se habilita al crear la encuesta"
                        @endif
                        :aria-current="step === {{ $number }} ? 'step' : null"
                    @else
                        @if ($state === 'current') aria-current="step" @endif
                        @if ($number === 1) title="El tipo se eligió al crear la encuesta y no se puede cambiar" @endif
                    @endif
                    class="group flex items-center gap-2 rounded-md px-1 py-0.5 {{ $tag === 'span' ? '' : 'enabled:hover:bg-gray-100 hover:bg-gray-100 disabled:cursor-not-allowed' }}">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold {{ $alpine ? '' : $circle[$state] }}"
                          @if ($alpine) :class="step > {{ $number }} ? @js($circle['done']) : (step === {{ $number }} ? @js($circle['current']) : @js($circle['next']))" @endif>
                        @if ($alpine)
                            <span x-text="step > {{ $number }} ? '✓' : '{{ $number }}'">{{ $number }}</span>
                        @else
                            {{ $state === 'done' ? '✓' : $number }}
                        @endif
                    </span>
                    <span class="{{ $alpine ? '' : ($state === 'current' ? 'font-semibold text-gray-900' : 'text-gray-600') }}"
                          @if ($alpine) :class="step === {{ $number }} ? 'font-semibold text-gray-900' : 'text-gray-600'" @endif>
                        {{ $label }}
                    </span>
                </{{ $tag }}>
            </li>
        @endforeach
    </ol>
</nav>
