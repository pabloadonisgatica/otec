<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Certificado de Asistencia — {{ $course_name }}</title>
    <style>
        @page { margin: 56px 64px 60px 64px; }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11.5px;
            color: #1f2937;
            line-height: 1.55;
        }

        .page { page-break-after: always; }
        .page:last-child { page-break-after: auto; }

        .logo { height: 60px; }
        .kicker { margin-top: 70px; font-size: 11px; letter-spacing: 3px; text-transform: uppercase; color: #6b7280; }
        .title { font-size: 24px; font-weight: bold; color: #111827; margin: 6px 0 34px; }

        .lead { font-size: 13px; }
        .name { font-size: 17px; font-weight: bold; color: #111827; }

        table { width: 100%; border-collapse: collapse; margin: 28px 0; }
        td { border: 1px solid #d1d5db; padding: 7px 9px; vertical-align: top; }
        td.label { width: 38%; background: #f3f4f6; color: #4b5563; }
        td.strong { font-weight: bold; }

        .issued { margin-top: 10px; color: #4b5563; }

        .signature { margin-top: 70px; width: 260px; text-align: center; }
        .signature img { height: 90px; }
        .signature .line { border-top: 1px solid #9ca3af; padding-top: 6px; }
        .signature .title-signer { color: #6b7280; font-size: 10.5px; }

        .footer { position: fixed; bottom: -36px; left: 0; right: 0; font-size: 8.5px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 6px; }
    </style>
</head>
<body>

<div class="footer">
    {{ $otec_name }}{{ $otec_name ? ' · ' : '' }}Certificado de Asistencia · {{ $code }}
</div>

@foreach ($certificates as $certificate)
    <div class="page">
        @if ($logo_path)
            <img src="{{ $logo_path }}" class="logo">
        @endif

        <div class="kicker">NCh 2728 · 7.5</div>
        <div class="title">Certificado de Asistencia</div>

        <p class="lead">
            {{ $otec_name ?: 'La OTEC' }} certifica que
        </p>
        <p class="name">{{ $certificate['name'] }}</p>
        <p class="lead">
            {{ $certificate['rut'] ? 'RUT ' . $certificate['rut'] : '' }}{{ $certificate['company'] ? ($certificate['rut'] ? ', de ' : 'de ') . $certificate['company'] . ',' : '' }}
            asistió al curso <strong>{{ $course_name }}</strong>{{ $period ? ', ' . $period : '' }}.
        </p>

        <table>
            <tr>
                <td class="label">Sesiones asistidas</td>
                <td>{{ $certificate['sessions'] }} de {{ $total_sessions }}</td>
            </tr>
            <tr>
                <td class="label">Horas asistidas</td>
                <td>{{ $certificate['hours'] }} de {{ $total_hours }} horas</td>
            </tr>
            <tr>
                <td class="label">Porcentaje de asistencia</td>
                <td class="strong">{{ $certificate['percent'] }} %</td>
            </tr>
            <tr>
                <td class="label">Código de la ejecución</td>
                <td>{{ $code }}</td>
            </tr>
        </table>

        <p class="issued">Emitido el {{ $issued_at }}.</p>

        <div class="signature">
            @if ($signature_path)
                <img src="{{ $signature_path }}">
            @endif
            <div class="line">
                {{ $signer_name ?: ' ' }}
                @if ($signer_title)
                    <div class="title-signer">{{ $signer_title }}</div>
                @endif
            </div>
        </div>
    </div>
@endforeach

</body>
</html>
