@php
    $sexOrder = ['mujer', 'hombre', 'no_binario', 'no_declarado'];
    $colors = [
        'mujer' => '#2a78d6',
        'hombre' => '#eb6834',
        'no_binario' => '#1baf7a',
        'no_declarado' => '#eda100',
    ];
    $uncapturedColor = '#c3c2b7';
    $labels = $report['sex_labels'];
    $primary = $config->primary_color ?? '#333';
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Composición por sexo</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11px;
            color: #333;
            margin: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table {
            margin-bottom: 20px;
            border-bottom: 2px solid {{ $primary }};
            padding-bottom: 10px;
        }

        .title {
            font-size: 17px;
            font-weight: bold;
            color: {{ $primary }};
            text-transform: uppercase;
        }

        .subtitle {
            font-size: 11px;
            color: #666;
            margin-top: 4px;
        }

        h2 {
            font-size: 13px;
            color: {{ $primary }};
            margin: 22px 0 4px;
        }

        .note {
            font-size: 10px;
            color: #666;
            margin-bottom: 8px;
        }

        .data-table th {
            background-color: #f2f2f2;
            border: 1px solid #ddd;
            padding: 5px;
            text-align: right;
            font-size: 10px;
        }

        .data-table th.left,
        .data-table td.left {
            text-align: left;
        }

        .data-table td {
            border: 1px solid #ddd;
            padding: 5px;
            text-align: right;
        }

        .data-table tr.total-row td {
            font-weight: bold;
            background-color: #fafafa;
        }

        .bar {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            height: 14px;
            margin-top: 4px;
        }

        .bar td {
            height: 14px;
            border: none;
            padding: 0;
        }

        .legend span {
            font-size: 10px;
            margin-right: 14px;
        }

        .swatch {
            display: inline-block;
            width: 9px;
            height: 9px;
        }

        .footer {
            margin-top: 26px;
            border-top: 1px solid #ddd;
            padding-top: 8px;
            font-size: 9px;
            color: #777;
            line-height: 1.5;
        }
    </style>
</head>

<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="title">Composición por sexo</div>
                <div class="subtitle">{{ $config->official_name ?? 'H. Ayuntamiento' }}</div>
            </td>
            <td style="text-align: right; vertical-align: bottom;">
                <div class="subtitle">
                    Generado el {{ \Carbon\Carbon::parse($report['generated_at'])->locale('es')->translatedFormat('d \d\e F \d\e Y, H:i') }}
                </div>
            </td>
        </tr>
    </table>

    <div class="legend">
        @foreach ($sexOrder as $key)
            <span><span class="swatch" style="background-color: {{ $colors[$key] }};"></span> {{ $labels[$key] }}</span>
        @endforeach
        <span><span class="swatch" style="background-color: {{ $uncapturedColor }};"></span> Sin capturar</span>
    </div>

    @php
        $renderSection = function (string $heading, ?string $note, array $rows) use ($sexOrder, $labels, $colors, $uncapturedColor) {
            echo '<h2>' . e($heading) . '</h2>';
            if ($note) {
                echo '<div class="note">' . e($note) . '</div>';
            }
            echo '<table class="data-table"><thead><tr><th class="left">Grupo</th>';
            foreach ($sexOrder as $key) {
                echo '<th>' . e($labels[$key]) . '</th>';
            }
            echo '<th>Sin capturar</th><th>Total</th></tr></thead><tbody>';

            foreach ($rows as $row) {
                $b = $row['breakdown'];
                $isTotal = ($row['is_total'] ?? false);
                echo '<tr class="' . ($isTotal ? 'total-row' : '') . '">';
                echo '<td class="left">' . e($row['name']);

                if ($b['total'] > 0) {
                    echo '<table class="bar"><tr>';
                    foreach ($sexOrder as $key) {
                        $count = $b['counts'][$key];
                        if ($count > 0) {
                            $width = $count * 100 / $b['total'];
                            echo '<td style="width:' . $width . '%; background-color:' . $colors[$key] . ';"></td>';
                        }
                    }
                    if ($b['uncaptured'] > 0) {
                        $width = $b['uncaptured'] * 100 / $b['total'];
                        echo '<td style="width:' . $width . '%; background-color:' . $uncapturedColor . ';"></td>';
                    }
                    echo '</tr></table>';
                }

                echo '</td>';

                foreach ($sexOrder as $key) {
                    $pct = $b['percentages'][$key];
                    echo '<td>' . $b['counts'][$key];
                    if ($pct !== null) {
                        echo ' <span style="color:#888;">(' . $pct . '%)</span>';
                    }
                    echo '</td>';
                }

                echo '<td>' . $b['uncaptured'] . '</td>';
                echo '<td>' . $b['total'] . '</td>';
                echo '</tr>';
            }

            echo '</tbody></table>';
        };
    @endphp

    {{-- Titularidades --}}
    @php
        $renderSection(
            'Titularidades por nivel jerárquico',
            'Separar dependencia de área hace visible la brecha entre niveles de mando, que un total agregado esconde.',
            [
                ['name' => 'Titulares de dependencia', 'breakdown' => $report['holders']['department']],
                ['name' => 'Titulares de área', 'breakdown' => $report['holders']['area']],
                ['name' => 'Total', 'breakdown' => $report['holders']['total'], 'is_total' => true],
            ]
        );
    @endphp

    @if ($report['holders']['leadership_gap'] !== null)
        <div class="note">
            Brecha entre niveles:
            <strong>{{ $report['holders']['leadership_gap'] > 0 ? '+' : '' }}{{ $report['holders']['leadership_gap'] }} puntos porcentuales</strong>
            de participación de mujeres en titularidades de dependencia respecto a las de área.
        </div>
    @endif

    {{-- Personas usuarias --}}
    @php
        $userRows = [];
        foreach ($report['users']['by_role'] as $role => $breakdown) {
            $userRows[] = ['name' => $role, 'breakdown' => $breakdown];
        }
        $userRows[] = ['name' => 'Total', 'breakdown' => $report['users']['total'], 'is_total' => true];

        $renderSection(
            'Personas usuarias del sistema',
            'Personal con cuenta activa, desglosado por rol de seguridad.',
            $userRows
        );
    @endphp

    {{-- Capacitaciones --}}
    @php
        $renderSection(
            'Asistencia a acciones de capacitación',
            $report['trainings']['sessions'] . ' ' . ($report['trainings']['sessions'] === 1 ? 'sesión registrada' : 'sesiones registradas')
                . ' · ' . $report['trainings']['total_hours'] . ' horas · '
                . $report['trainings']['attendances'] . ' ' . ($report['trainings']['attendances'] === 1 ? 'asistencia' : 'asistencias')
                . '. Se contabilizan asistencias, no personas.',
            [
                ['name' => 'Padrón de asistentes', 'breakdown' => $report['trainings']['composition'], 'is_total' => true],
            ]
        );
    @endphp

    <div class="footer">
        Los porcentajes se calculan sobre las personas con sexo capturado, no sobre el total de registros;
        incluir los registros sin dato en el denominador subestimaría todas las categorías. La cobertura de
        captura se reporta en la columna «Sin capturar» para que las cifras sean auditables.
        El dato de sexo es autodeclarado y de captura opcional.
    </div>
</body>

</html>
