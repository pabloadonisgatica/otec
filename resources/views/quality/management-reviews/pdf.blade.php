@php use App\Models\ManagementReview; @endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Revisión por la Dirección {{ $review->code }}</title>
    <style>
        @page { margin: 48px 52px 56px 52px; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 10.5px; color: #1f2937; line-height: 1.5; }
        .logo { height: 46px; }
        h1 { font-size: 18px; margin: 18px 0 2px; color: #111827; }
        .sub { color: #6b7280; margin: 0 0 16px; }
        h2 { font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #374151; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; margin: 20px 0 8px; }
        h3 { font-size: 10.5px; margin: 10px 0 2px; color: #111827; }
        p { margin: 0 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-weight: bold; }
        td.value { width: 22%; font-weight: bold; }
        .group td { background: #f9fafb; font-weight: bold; color: #4b5563; }
        .pre { white-space: pre-line; }
        .footer { position: fixed; bottom: -32px; left: 0; right: 0; font-size: 8px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 5px; }
    </style>
</head>
<body>
    <div class="footer">{{ $otec_name }}{{ $otec_name ? ' · ' : '' }}Acta de Revisión por la Dirección {{ $review->code }} · NCh 2728 5.6</div>

    @if ($logo_path)
        <img src="{{ $logo_path }}" class="logo">
    @endif

    <h1>Acta de Revisión por la Dirección</h1>
    <p class="sub">{{ $review->code }} · {{ $review->review_date->format('d-m-Y') }} · Período revisado: {{ $review->period_from->format('d-m-Y') }} al {{ $review->period_to->format('d-m-Y') }}</p>

    <h2>Participantes</h2>
    <p class="pre">{{ $review->attendees }}</p>

    <h2>Indicadores del período</h2>
    <table>
        @foreach ($review->indicators ?? [] as $group => $kpis)
            <tr class="group"><td colspan="3">{{ $group }}</td></tr>
            @foreach ($kpis as $kpi)
                <tr>
                    <td>{{ $kpi['label'] }}</td>
                    <td class="value">{{ $kpi['value'] }}</td>
                    <td>{{ $kpi['detail'] }}</td>
                </tr>
            @endforeach
        @endforeach
    </table>

    @foreach (['Información de entrada (5.6.2)' => [ManagementReview::INPUTS, $review->inputs ?? []], 'Resultados de la revisión (5.6.3)' => [ManagementReview::OUTPUTS, $review->outputs ?? []]] as $title => [$labels, $values])
        <h2>{{ $title }}</h2>
        @forelse (array_intersect_key($labels, $values) as $key => $label)
            <h3>{{ $label }}</h3>
            <p class="pre">{{ $values[$key] }}</p>
        @empty
            <p>Sin información registrada.</p>
        @endforelse
    @endforeach

    <h2>Acciones acordadas</h2>
    @if (empty($review->actions))
        <p>Sin acciones acordadas.</p>
    @else
        <table>
            <tr><th>Acción</th><th style="width: 28%">Responsable</th><th style="width: 15%">Plazo</th></tr>
            @foreach ($review->actions as $action)
                <tr>
                    <td>{{ $action['action'] }}</td>
                    <td>{{ $action['responsible'] ?: '—' }}</td>
                    <td>{{ ! empty($action['due_date']) ? \Illuminate\Support\Carbon::parse($action['due_date'])->format('d-m-Y') : '—' }}</td>
                </tr>
            @endforeach
        </table>
    @endif
</body>
</html>
