{{--
    Libro de Control de Clases: carta horizontal, una hoja por sesión.
    Solo control de asistencia (sin contenidos ni evaluaciones).
    Los datos que el cliente no entregó quedan en blanco para completarlos a mano.
--}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Libro de Control de Clases - {{ $execution->internal_code }}</title>
    <style>
        @font-face {
            font-family: 'Jakarta';
            font-weight: normal;
            src: url('{{ $fonts['regular'] }}') format('truetype');
        }
        @font-face {
            font-family: 'Jakarta';
            font-weight: bold;
            src: url('{{ $fonts['bold'] }}') format('truetype');
        }

        @page { margin: 24px 28px; }

        body {
            font-family: 'Jakarta', sans-serif;
            font-size: 8.5px;
            color: #111;
        }

        h1 {
            font-size: 13px;
            text-transform: uppercase;
            margin: 0 0 8px 0;
        }

        table { width: 100%; border-collapse: collapse; }

        .header-table td {
            padding: 2px 4px;
            vertical-align: top;
        }

        .header-table .label {
            font-weight: bold;
            width: 120px;
            white-space: nowrap;
        }

        .session {
            margin: 10px 0 6px 0;
            padding: 5px 6px;
            background: #eee;
            font-weight: bold;
            font-size: 9.5px;
            text-transform: uppercase;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #999;
            padding: 3px 4px;
            text-align: left;
            vertical-align: middle;
        }

        .data-table th {
            background: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }

        .data-table tr { page-break-inside: avoid; }

        .row-cell { height: 24px; }

        .text-center { text-align: center; }

        .page-break { page-break-before: always; }

        .small-note {
            font-size: 7px;
            color: #555;
            margin-top: 6px;
        }
    </style>
</head>
<body>

@foreach ($sheets as $sheetIndex => $session)
    @if ($sheetIndex > 0)
        <div class="page-break"></div>
    @endif

    <h1>Libro de Control de Clases</h1>

    <table class="header-table">
        <tr>
            <td class="label">Nombre de OTEC:</td>
            <td>{{ $otecName }}</td>
            <td class="label">Código interno curso:</td>
            <td>{{ $execution->course->folio ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Actividad de capacitación:</td>
            <td>{{ $execution->course_name }}</td>
            <td class="label">Código SENCE:</td>
            <td>{{ $execution->course->sence_code ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Fecha de ejecución:</td>
            <td>
                {{ \Carbon\Carbon::parse($execution->start_date)->format('d/m/Y') }}
                al {{ $execution->end_date ? \Carbon\Carbon::parse($execution->end_date)->format('d/m/Y') : '—' }}
            </td>
            <td class="label">Duración:</td>
            <td>{{ $execution->course_hours }} horas</td>
        </tr>
        <tr>
            <td class="label">Lugar de ejecución:</td>
            <td>{{ $execution->place ?? '—' }}</td>
            <td class="label">Horario:</td>
            <td>{{ $execution->scheduleSummary() }}</td>
        </tr>
        <tr>
            <td class="label">Relator(es):</td>
            <td>{{ $execution->instructors->pluck('name')->implode(' / ') ?: '—' }}</td>
            <td class="label">Observaciones:</td>
            <td>{{ $execution->observations ?? '' }}</td>
        </tr>
    </table>

    <div class="session">
        Control de asistencia
        @if ($session)
            &nbsp;·&nbsp; Sesión {{ $sheetIndex + 1 }} de {{ $sheets->count() }}
            &nbsp;·&nbsp; {{ \Carbon\Carbon::parse($session->session_date)->format('d-m-Y') }}
            @if ($session->start_time)
                &nbsp;·&nbsp; {{ \Carbon\Carbon::parse($session->start_time)->format('H:i') }}
                a {{ \Carbon\Carbon::parse($session->end_time)->format('H:i') }}
            @endif
        @else
            &nbsp;·&nbsp; Fecha: ____ / ____ / ________
        @endif
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 18px;">N°</th>
                <th style="width: 150px;">Apellidos, Nombre</th>
                <th style="width: 70px;">RUT</th>
                <th style="width: 140px;">Email</th>
                <th style="width: 110px;">Empresa</th>
                <th style="width: 100px;">Cargo desempeñado</th>
                <th>Firma</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($execution->participants as $i => $participant)
                <tr>
                    <td class="row-cell text-center">{{ $i + 1 }}</td>
                    <td>{{ $participant->last_name }}, {{ $participant->first_name }}</td>
                    <td>{{ $participant->rut }}</td>
                    <td>{{ $participant->email }}</td>
                    <td>{{ $participant->company->name ?? '' }}</td>
                    <td>{{ $participant->position }}</td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">La ejecución no tiene participantes inscritos.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="small-note">
        Documento para impresión y registro manual de asistencia. Generado el {{ now()->format('d-m-Y H:i') }}.
    </p>
@endforeach

</body>
</html>
