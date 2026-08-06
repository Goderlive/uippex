/**
 * Programado contra ejecutado por trimestre.
 *
 * Barras agrupadas y no una serie de tiempo: la programación real está cargada
 * sólo en el mes de cierre de cada trimestre, así que una línea mensual sería
 * ocho ceros y cuatro picos. Un solo eje de valor — el cumplimiento va como
 * texto bajo cada grupo, nunca como segundo eje.
 */
const WIDTH = 820;
const HEIGHT = 300;
const MARGIN = { top: 28, right: 16, bottom: 56, left: 68 };

const PLOT_WIDTH = WIDTH - MARGIN.left - MARGIN.right;
const PLOT_HEIGHT = HEIGHT - MARGIN.top - MARGIN.bottom;

const formatValue = (value) =>
    new Intl.NumberFormat('es-MX', { maximumFractionDigits: 0 }).format(value);

/** Escala "bonita": redondea el techo al siguiente múltiplo legible. */
function niceCeiling(max) {
    if (max <= 0) return 1;
    const magnitude = 10 ** Math.floor(Math.log10(max));
    return Math.ceil(max / (magnitude / 2)) * (magnitude / 2);
}

export default function QuarterlyChart({ quarters }) {
    const maxValue = Math.max(
        ...quarters.flatMap((q) => [q.programmed, q.executed]),
        0,
    );
    const ceiling = niceCeiling(maxValue);

    const groupWidth = PLOT_WIDTH / quarters.length;
    const barWidth = Math.min(52, (groupWidth - 24) / 2);
    const y = (value) => PLOT_HEIGHT - (value / ceiling) * PLOT_HEIGHT;

    const ticks = [0, 0.25, 0.5, 0.75, 1].map((fraction) => fraction * ceiling);

    const series = [
        { key: 'programmed', label: 'Programado', color: 'var(--viz-programmed)' },
        { key: 'executed', label: 'Ejecutado', color: 'var(--viz-executed)' },
    ];

    return (
        <figure className="m-0">
            <svg
                viewBox={`0 0 ${WIDTH} ${HEIGHT}`}
                className="h-auto w-full"
                role="img"
                aria-label={quarters
                    .map(
                        (q) =>
                            `${q.label}: programado ${formatValue(q.programmed)}, ejecutado ${formatValue(q.executed)}`,
                    )
                    .join('; ')}
            >
                <g transform={`translate(${MARGIN.left},${MARGIN.top})`}>
                    {ticks.map((tick) => (
                        <g key={tick}>
                            <line
                                x1={0}
                                x2={PLOT_WIDTH}
                                y1={y(tick)}
                                y2={y(tick)}
                                stroke="var(--viz-grid)"
                                strokeWidth={1}
                            />
                            <text
                                x={-12}
                                y={y(tick)}
                                textAnchor="end"
                                dominantBaseline="middle"
                                className="fill-gray-500 text-[13px] tabular-nums dark:fill-gray-400"
                            >
                                {formatValue(tick)}
                            </text>
                        </g>
                    ))}

                    <line
                        x1={0}
                        x2={PLOT_WIDTH}
                        y1={PLOT_HEIGHT}
                        y2={PLOT_HEIGHT}
                        stroke="var(--viz-axis)"
                        strokeWidth={1}
                    />

                    {quarters.map((quarter, index) => {
                        const groupX = index * groupWidth;
                        // 2px de separación entre las dos barras del grupo.
                        const offset = (groupWidth - barWidth * 2 - 2) / 2;

                        return (
                            <g key={quarter.quarter} transform={`translate(${groupX},0)`}>
                                {series.map((serie, serieIndex) => {
                                    const value = quarter[serie.key];
                                    const barX = offset + serieIndex * (barWidth + 2);
                                    const barY = y(value);
                                    const barHeight = Math.max(PLOT_HEIGHT - barY, 0);

                                    return (
                                        <g key={serie.key}>
                                            <rect
                                                x={barX}
                                                y={barY}
                                                width={barWidth}
                                                height={barHeight}
                                                rx={4}
                                                fill={serie.color}
                                            >
                                                <title>
                                                    {`${quarter.label} · ${serie.label}: ${formatValue(value)}`}
                                                </title>
                                            </rect>
                                            {barHeight > 0 && (
                                                <text
                                                    x={barX + barWidth / 2}
                                                    y={barY - 7}
                                                    textAnchor="middle"
                                                    className="fill-gray-700 text-[13px] font-semibold tabular-nums dark:fill-gray-200"
                                                >
                                                    {formatValue(value)}
                                                </text>
                                            )}
                                        </g>
                                    );
                                })}

                                <text
                                    x={groupWidth / 2}
                                    y={PLOT_HEIGHT + 24}
                                    textAnchor="middle"
                                    className="fill-gray-700 text-[14px] font-semibold dark:fill-gray-200"
                                >
                                    {quarter.label}
                                </text>
                                <text
                                    x={groupWidth / 2}
                                    y={PLOT_HEIGHT + 43}
                                    textAnchor="middle"
                                    className="fill-gray-500 text-[13px] tabular-nums dark:fill-gray-400"
                                >
                                    {!quarter.is_due
                                        ? 'no vencido'
                                        : quarter.compliance === null
                                          ? 'sin meta'
                                          : `${quarter.compliance}%`}
                                </text>
                            </g>
                        );
                    })}
                </g>
            </svg>

            <figcaption className="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2">
                {series.map((serie) => (
                    <span key={serie.key} className="flex items-center gap-2">
                        <span
                            className="inline-block h-3 w-3 rounded-sm"
                            style={{ backgroundColor: serie.color }}
                            aria-hidden="true"
                        />
                        <span className="text-sm text-gray-600 dark:text-gray-300">
                            {serie.label}
                        </span>
                    </span>
                ))}
                <span className="text-sm text-gray-500 dark:text-gray-400">
                    El porcentaje bajo cada trimestre es el cumplimiento.
                </span>
            </figcaption>
        </figure>
    );
}
