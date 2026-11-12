<x-ui.section class="mt-6">

    <x-slot:header>
        <x-ui.section-header
            title="Encuestas"
            subtitle="Encuestas del módulo Encuestas asociadas a esta ejecución." />
    </x-slot:header>

    @if ($execution->executionSurvey)

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">

            <div>
                <p class="text-sm text-gray-500 mb-1">Plantilla usada</p>
                <p class="font-medium text-gray-900 mb-4">
                    {{ $execution->executionSurvey->template->name }}
                </p>

                <p class="text-sm text-gray-500 mb-1">Link para compartir</p>
                <div class="flex items-center gap-2 mb-4" x-data="{ copied: false }">
                    <input
                        id="survey-link-{{ $execution->id }}"
                        type="text"
                        readonly
                        value="{{ $execution->executionSurvey->publicUrl() }}"
                        class="flex-1 text-sm rounded-lg border-gray-300 bg-gray-50"
                        onclick="this.select()">

                    {{-- Copiar --}}
                    <button
                        type="button"
                        @click="
                            navigator.clipboard.writeText('{{ $execution->executionSurvey->publicUrl() }}');
                            copied = true;
                            setTimeout(() => copied = false, 2000)
                        "
                        class="shrink-0 px-3 py-2 rounded-lg border border-gray-300 text-xs text-gray-700 hover:bg-gray-50 flex items-center gap-1.5 transition"
                        :class="copied ? 'border-green-400 text-green-700 bg-green-50' : ''">
                        <svg x-show="!copied" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                        <svg x-show="copied" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span x-text="copied ? 'Copiado' : 'Copiar'"></span>
                    </button>

                    {{-- Abrir encuesta --}}
                    <a href="{{ $execution->executionSurvey->publicUrl() }}"
                       target="_blank"
                       class="shrink-0 px-3 py-2 rounded-lg border border-indigo-300 text-xs text-indigo-700 bg-indigo-50 hover:bg-indigo-100 flex items-center gap-1.5 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                        Ver encuesta
                    </a>
                </div>

                <div class="flex flex-wrap gap-3">
                    {{-- Descargar QR --}}
                    <a href="{{ route('executions.survey.qr-download', $execution) }}"
                       class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs text-gray-700 hover:bg-gray-50">
                        ⬇ Descargar QR
                    </a>

                    {{-- Borrar respuestas de prueba --}}
                    <form method="POST"
                          action="{{ route('executions.survey.clear-responses', $execution) }}"
                          onsubmit="return confirm('¿Eliminar TODAS las respuestas registradas? Esta acción no se puede deshacer.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-3 py-1.5 rounded-lg border border-orange-300 text-xs text-orange-600 hover:bg-orange-50">
                            🗑 Borrar respuestas de prueba
                        </button>
                    </form>

                    {{-- Eliminar encuesta completa --}}
                    <form method="POST"
                          action="{{ route('executions.survey-template.destroy', $execution) }}"
                          onsubmit="return confirm('¿Eliminar esta encuesta y sus respuestas? Esta acción no se puede deshacer.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600 text-xs hover:underline">
                            Eliminar encuesta
                        </button>
                    </form>
                </div>
            </div>

            <div class="flex flex-col items-center">
                <div class="border border-gray-200 rounded-xl p-4 bg-white">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(180)->generate($execution->executionSurvey->publicUrl()) !!}
                </div>
                <p class="text-xs text-gray-400 mt-2">Código QR para entregar a los participantes</p>
            </div>

        </div>

        @if ($executionSurveyResults)

            <div class="mt-8 border-t pt-6">

                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-900">
                        Resultados — {{ $executionSurveyResults['total_responses'] }} respuesta(s)
                    </h3>

                    @if ($executionSurveyResults['total_responses'] > 0)
                        <a href="{{ route('executions.survey.export', $execution) }}"
                           class="px-4 py-2 rounded-lg border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">
                            ⬇ Descargar Excel
                        </a>
                    @endif
                </div>

                @if ($executionSurveyResults['total_responses'] === 0)

                    <x-ui.empty-state
                        title="Aún no hay respuestas"
                        message="Cuando los participantes respondan la encuesta, los resultados aparecerán aquí." />

                @else

                    @foreach ($executionSurveyResults['by_instructor'] as $row)
                        <div class="mb-6">
                            <h4 class="text-sm font-semibold text-gray-700 uppercase mb-3">
                                Relator: {{ $row['instructor']->name }}
                                <span class="ms-2 normal-case font-normal text-gray-500">
                                    · {{ $row['responses_count'] }} {{ $row['responses_count'] === 1 ? 'respuesta' : 'respuestas' }}
                                </span>
                            </h4>
                            @if ($row['responses_count'] === 0)
                                <p class="text-sm text-gray-500">Ningún participante ha evaluado a este relator todavía.</p>
                            @else
                                @foreach ($row['sections'] as $sectionResult)
                                    @include('executions.partials.survey-field-results', ['fields' => $sectionResult['fields']])
                                @endforeach
                            @endif
                        </div>
                    @endforeach

                @endif

            </div>

        @endif

    @endif

    {{-- Encuestas del módulo Encuestas asociadas a esta ejecución --}}
    @php
        $newSurveyUrl = route('questionnaires.create', ['execution_id' => $execution->id]);
    @endphp

    @if ($executionQuestionnaires->isNotEmpty())
        <div class="{{ $execution->executionSurvey ? 'mt-8 border-t pt-6' : '' }}">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-semibold text-gray-900">Encuestas asociadas</h3>
                <a href="{{ $newSurveyUrl }}" class="text-sm text-indigo-600 hover:underline">+ Crear otra encuesta</a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left border-b bg-gray-50">
                            <th class="py-2 px-3">Encuesta</th>
                            <th class="py-2 px-3">Tipo</th>
                            <th class="py-2 px-3">Estado</th>
                            <th class="py-2 px-3 text-right">Respuestas</th>
                            <th class="py-2 px-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($executionQuestionnaires as $questionnaire)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-2 px-3 font-medium text-gray-900">{{ $questionnaire->name }}</td>
                                <td class="py-2 px-3 text-gray-600">{{ $questionnaire->type->label() }}</td>
                                <td class="py-2 px-3"><x-ui.status-badge domain="questionnaire" :status="$questionnaire->status()" /></td>
                                <td class="py-2 px-3 text-right tabular-nums">{{ $questionnaire->responses_count }}</td>
                                <td class="py-2 px-3 text-right whitespace-nowrap">
                                    <a href="{{ route('questionnaires.results.summary', $questionnaire) }}" class="text-indigo-600 hover:underline">Ver resultados</a>
                                    <span class="text-gray-300 mx-1">·</span>
                                    <a href="{{ route('questionnaires.edit', $questionnaire) }}" class="text-indigo-600 hover:underline">Link y QR</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif (! $execution->executionSurvey)
        <div class="rounded-lg border-2 border-dashed border-gray-200 px-6 py-10 text-center">
            <p class="font-medium text-gray-900">Esta ejecución todavía no tiene encuesta</p>
            <p class="mt-1 text-sm text-gray-500">
                Las encuestas se crean en el módulo Encuestas. Al crearla, asóciala a esta ejecución
                y aquí verás su estado y sus respuestas.
            </p>
            <a href="{{ $newSurveyUrl }}"
               class="mt-4 inline-flex items-center px-4 py-2 rounded-md bg-indigo-600 text-white text-sm hover:bg-indigo-700">
                Crear encuesta para esta ejecución
            </a>
        </div>
    @endif

</x-ui.section>
