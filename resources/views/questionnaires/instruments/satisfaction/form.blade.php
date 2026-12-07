{{--
    Encuesta de satisfacción libre: misma página que responde el participante
    en la encuesta de la ejecución (execution_survey/show). Asociada a una
    ejecución con varios relatores, el participante elige primero a su relator.
    También la usa la encuesta de satisfacción del cliente (sin relator, con
    los datos de quien responde).
--}}
@php
    $bannerUrl = $questionnaire->bannerUrl() ?? $instrument->templateBannerUrl();
    $description = $questionnaire->description ?: $instrument->templateDescription();
    $instructorName = $instrument->instructorName();
    $instructors = $instrument->instructors();
    $chooseInstructor = count($instructors) > 1;
    $selectedInstructor = (string) old('answers.instructor', count($instructors) === 1 ? array_key_first($instructors) : '');
    $respondentLabels = \App\Models\Questionnaire::RESPONDENT_FIELDS;
@endphp
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ $instrument->title() }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-100 min-h-screen">

        @auth
            <div class="bg-gray-800 text-gray-100 text-sm">
                <div class="max-w-2xl mx-auto px-4 py-2 flex flex-wrap items-center justify-between gap-2">
                    <span>Vista de administrador · Estado: <strong>{{ $questionnaire->statusLabel() }}</strong></span>
                    <a href="{{ route('questionnaires.edit', $questionnaire) }}" class="underline">Volver a la encuesta</a>
                </div>
            </div>
        @endauth

        <div class="py-10 px-4">
            <div class="max-w-2xl mx-auto">

                {{-- Banner --}}
                @if ($bannerUrl)
                    <div class="mb-4 rounded-xl overflow-hidden">
                        <img src="{{ $bannerUrl }}" alt="Banner" class="w-full object-cover max-h-40">
                    </div>
                @endif

                <div class="bg-white shadow-sm rounded-xl border border-gray-200 p-6 sm:p-8">

                    <h1 class="text-lg font-semibold text-gray-900">{{ $instrument->title() }}</h1>
                    <p class="text-sm text-gray-500 mt-1">{{ $questionnaire->name }}</p>
                    @include('questionnaires.public._context')

                    @if ($description)
                        <div class="mt-4 text-sm text-gray-700 whitespace-pre-line border-l-2 border-indigo-200 pl-4">
                            {{ $description }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mt-6 p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
                            <p class="font-semibold mb-2">Por favor completa todos los campos requeridos:</p>
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST"
                          action="{{ route('questionnaires.public.store', $questionnaire->token) }}"
                          x-data="{ sending: false, instructor: @js($selectedInstructor), names: @js((object) $instructors) }" @submit="sending = true"
                          class="mt-8 space-y-8">

                        @csrf

                        {{-- Campo trampa anti-bots --}}
                        <div style="position:absolute; left:-10000px;" aria-hidden="true">
                            <label>No completar <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>

                        {{-- Datos de quien responde (encuesta del cliente) --}}
                        @if (! empty($respondentFields))
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach ($respondentFields as $field => $mode)
                                    <div>
                                        <label for="respondent_{{ $field }}" class="block text-sm font-medium text-gray-700">
                                            {{ $respondentLabels[$field] }}@if ($mode === 'required')<span class="text-red-600"> *</span>@endif
                                        </label>
                                        <input id="respondent_{{ $field }}" name="respondent[{{ $field }}]"
                                               type="{{ $field === 'email' ? 'email' : 'text' }}" maxlength="150" @required($mode === 'required')
                                               value="{{ old("respondent.$field") }}"
                                               class="mt-1 w-full rounded-md border-gray-300 @error("respondent.$field") border-red-400 @enderror">
                                        @error("respondent.$field")
                                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Relator que le hizo clases (ejecución con varios relatores) --}}
                        @if ($chooseInstructor)
                            <fieldset>
                                <legend class="text-sm font-semibold text-gray-900">
                                    ¿Qué relator te hizo clases? <span class="text-red-500">*</span>
                                </legend>
                                <p class="text-xs text-gray-500 mt-1">Elige a tu relator. Solo vas a evaluar a esa persona.</p>

                                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    @foreach ($instructors as $id => $name)
                                        <label class="flex items-center gap-3 rounded-lg border p-3 cursor-pointer transition"
                                               :class="instructor === '{{ $id }}' ? 'border-indigo-500 bg-indigo-50' : 'border-gray-300 hover:bg-gray-50'">
                                            <input type="radio" name="answers[instructor]" value="{{ $id }}"
                                                   x-model="instructor" class="h-4 w-4 text-indigo-600">
                                            <span class="w-8 h-8 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold text-sm shrink-0">
                                                {{ mb_strtoupper(mb_substr($name, 0, 1)) }}
                                            </span>
                                            <span class="text-sm font-medium text-gray-900">{{ $name }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                @error('answers.instructor')
                                    <p class="text-red-600 text-xs mt-2">{{ $message }}</p>
                                @enderror
                            </fieldset>

                            <p x-show="! instructor" class="text-sm text-gray-500">
                                Cuando elijas a tu relator aparecerán las preguntas.
                            </p>
                        @elseif (count($instructors) === 1)
                            <input type="hidden" name="answers[instructor]" value="{{ array_key_first($instructors) }}">
                        @endif

                        <div class="rounded-xl border-2 border-indigo-100 bg-indigo-50/40 p-5"
                             @if ($chooseInstructor) x-show="instructor" x-cloak @endif>

                            {{-- Identidad del relator --}}
                            @if ($chooseInstructor)
                            <div class="flex items-center gap-3 mb-6 pb-4 border-b border-indigo-100">
                                <div class="w-10 h-10 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold text-base shrink-0"
                                     x-text="(names[instructor] || '').charAt(0).toUpperCase()"></div>
                                <div>
                                    <p class="text-xs text-indigo-600 font-semibold uppercase tracking-wide">Evaluando a</p>
                                    <p class="text-base font-bold text-gray-900" x-text="names[instructor]"></p>
                                </div>
                            </div>
                            @elseif ($instructorName !== '')
                            <div class="flex items-center gap-3 mb-6 pb-4 border-b border-indigo-100">
                                <div class="w-10 h-10 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold text-base shrink-0">
                                    {{ mb_strtoupper(mb_substr($instructorName, 0, 1)) }}
                                </div>
                                <div>
                                    <p class="text-xs text-indigo-600 font-semibold uppercase tracking-wide">Evaluando a</p>
                                    <p class="text-base font-bold text-gray-900">{{ $instructorName }}</p>
                                </div>
                            </div>
                            @endif

                            {{-- Todas las secciones de la plantilla --}}
                            @foreach ($instrument->sections() as $section)
                                <div class="{{ ! $loop->first ? 'mt-7 pt-6 border-t border-indigo-100' : '' }}">

                                    @if ($section['title'])
                                        <h2 class="text-sm font-semibold text-indigo-700 uppercase tracking-wide mb-1">
                                            {{ $section['title'] }}
                                        </h2>
                                    @endif

                                    @if ($section['description'])
                                        <p class="text-xs text-gray-500 mb-4 whitespace-pre-line">
                                            {{ $section['description'] }}
                                        </p>
                                    @else
                                        <div class="mb-4"></div>
                                    @endif

                                    <div class="space-y-7">
                                        @foreach ($section['fields'] as $field)
                                            @include('execution_survey.partials.field', [
                                                'field'   => (object) $field,
                                                'name'    => "answers[{$field['number']}]",
                                                'old_key' => "answers.{$field['number']}",
                                            ])
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                        </div>

                        <button type="submit" :disabled="sending"
                                class="w-full px-5 py-3 rounded-lg bg-indigo-600 text-white font-bold text-base hover:bg-indigo-700 transition disabled:opacity-50">
                            Enviar respuestas
                        </button>

                    </form>

                </div>
            </div>
        </div>

    </body>
</html>
