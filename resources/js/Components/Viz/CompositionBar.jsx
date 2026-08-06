import { SEX_ORDER } from './palette';

/**
 * Barra de proporción para un desglose de composición por sexo.
 *
 * Los porcentajes se calculan sobre la base declarada, igual que en el
 * servidor; el segmento "sin capturar" se dibuja sobre el total para que la
 * barra nunca oculte cuánto dato falta.
 */
export default function CompositionBar({ breakdown, labels, height = 28 }) {
    const { total, counts, uncaptured } = breakdown;

    if (!total) {
        return (
            <div className="text-sm italic text-gray-500 dark:text-gray-400">
                Sin registros
            </div>
        );
    }

    const segments = [
        ...SEX_ORDER.filter((key) => counts[key] > 0).map((key) => ({
            key,
            label: labels[key],
            count: counts[key],
            color: `var(--viz-${key})`,
        })),
        ...(uncaptured > 0
            ? [{
                key: 'sin_capturar',
                label: 'Sin capturar',
                count: uncaptured,
                color: 'var(--viz-uncaptured)',
            }]
            : []),
    ];

    return (
        <div
            className="flex w-full overflow-hidden rounded"
            style={{ height, gap: 2 }}
            role="img"
            aria-label={segments
                .map((s) => `${s.label}: ${s.count} de ${total}`)
                .join('; ')}
        >
            {segments.map((segment) => {
                const share = (segment.count / total) * 100;

                return (
                    <div
                        key={segment.key}
                        className="flex items-center justify-center first:rounded-l last:rounded-r"
                        style={{ width: `${share}%`, backgroundColor: segment.color }}
                        title={`${segment.label}: ${segment.count} (${share.toFixed(1)}% del total)`}
                    >
                        {share >= 12 && (
                            <span className="px-1 text-xs font-semibold text-white mix-blend-luminosity">
                                {segment.count}
                            </span>
                        )}
                    </div>
                );
            })}
        </div>
    );
}

/**
 * Leyenda compartida. Para dos o más series la identidad nunca puede depender
 * solo del color, así que la leyenda siempre acompaña a las barras.
 */
export function CompositionLegend({ labels, includeUncaptured = true }) {
    const entries = [
        ...SEX_ORDER.map((key) => ({ key, label: labels[key], color: `var(--viz-${key})` })),
        ...(includeUncaptured
            ? [{ key: 'sin_capturar', label: 'Sin capturar', color: 'var(--viz-uncaptured)' }]
            : []),
    ];

    return (
        <ul className="flex flex-wrap items-center gap-x-5 gap-y-2">
            {entries.map((entry) => (
                <li key={entry.key} className="flex items-center gap-2">
                    <span
                        className="inline-block h-3 w-3 rounded-sm"
                        style={{ backgroundColor: entry.color }}
                        aria-hidden="true"
                    />
                    <span className="text-sm text-gray-600 dark:text-gray-300">
                        {entry.label}
                    </span>
                </li>
            ))}
        </ul>
    );
}
