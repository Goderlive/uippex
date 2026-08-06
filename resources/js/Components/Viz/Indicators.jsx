import { STATUS } from '@/Components/Viz/palette';

/**
 * Indicadores compartidos entre el tablero interno y la consulta pública.
 * Viven aquí para que el semáforo signifique exactamente lo mismo en los dos
 * lados: un ciudadano y un director tienen que ver el mismo color para el
 * mismo número.
 */

export const nf = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 0 });

export function StatTile({ label, value, caption, accent }) {
    return (
        <div className="rounded-lg border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <p className="text-sm font-medium text-gray-500 dark:text-gray-400">{label}</p>
            <p
                className="mt-2 text-3xl font-bold text-gray-900 dark:text-gray-100"
                style={accent ? { color: accent } : undefined}
            >
                {value}
            </p>
            {caption && (
                <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">{caption}</p>
            )}
        </div>
    );
}

/** Punto de color + etiqueta: el estatus nunca se comunica sólo por color. */
export function StatusBadge({ status }) {
    const meta = STATUS[status] ?? STATUS.sin_meta;

    return (
        <span className="inline-flex items-center gap-2 whitespace-nowrap">
            <span
                className="inline-block h-2.5 w-2.5 shrink-0 rounded-full"
                style={{ backgroundColor: meta.color }}
                aria-hidden="true"
            />
            <span className="text-sm text-gray-700 dark:text-gray-300">{meta.label}</span>
        </span>
    );
}

/** Barra de cumplimiento. Se dibuja contra un techo del 100% y se recorta el
 *  excedente visualmente, pero el número que se muestra nunca se capa. */
export function ComplianceBar({ compliance, status }) {
    if (compliance === null) {
        return <span className="text-xs italic text-gray-400">sin meta</span>;
    }

    const meta = STATUS[status] ?? STATUS.sin_meta;

    return (
        <div className="flex items-center gap-3">
            <div className="h-2 w-full min-w-[80px] overflow-hidden rounded bg-gray-100 dark:bg-gray-700">
                <div
                    className="h-full rounded"
                    style={{
                        width: `${Math.min(compliance, 100)}%`,
                        backgroundColor: meta.color,
                    }}
                />
            </div>
            <span className="w-16 shrink-0 text-right text-sm font-semibold tabular-nums text-gray-900 dark:text-gray-100">
                {compliance}%
            </span>
        </div>
    );
}
