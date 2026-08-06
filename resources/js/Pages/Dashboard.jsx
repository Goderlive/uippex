import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, usePage, Link } from '@inertiajs/react';
import QuarterlyChart from '@/Components/Viz/QuarterlyChart';
import { STATUS, VIZ_STYLE } from '@/Components/Viz/palette';

const nf = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 0 });

function StatTile({ label, value, caption, accent }) {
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
function StatusBadge({ status }) {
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
function ComplianceBar({ compliance, status }) {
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

export default function Dashboard({ metrics, scope }) {
    const { tenantId, municipal_config } = usePage().props;
    const primaryColor = municipal_config?.primary_color || '#6366f1';
    const { summary, quarters, departments, lagging, month_name } = metrics;

    const complianceLabel =
        summary.compliance === null ? '—' : `${summary.compliance}%`;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                        <span className="capitalize" style={{ color: primaryColor }}>
                            {municipal_config?.official_name || tenantId}
                        </span>
                        <span className="ml-2 text-sm font-normal text-gray-500 dark:text-gray-400">
                            avance acumulado a {month_name}
                        </span>
                    </h2>
                    {!scope.is_admin && (
                        <span className="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            {scope.department_name}
                        </span>
                    )}
                </div>
            }
        >
            <Head title="Tablero de avance" />
            <style>{VIZ_STYLE}</style>

            <div className="viz-root py-10">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="grid grid-cols-1 gap-6 md:grid-cols-4">
                        <StatTile
                            label="Cumplimiento acumulado"
                            value={complianceLabel}
                            caption={`${nf.format(summary.executed_to_date)} de ${nf.format(summary.programmed_to_date)} programado`}
                            accent={primaryColor}
                        />
                        <StatTile
                            label="Actividades con meta"
                            value={nf.format(summary.activities_with_target)}
                            caption={`de ${nf.format(summary.activities_total)} registradas`}
                        />
                        <StatTile
                            label="Reportes validados"
                            value={nf.format(summary.reports_validated)}
                            caption="sólo éstos cuentan como avance"
                        />
                        <StatTile
                            label="Pendientes de validar"
                            value={nf.format(summary.reports_pending)}
                            caption="carga de trabajo de Planeación"
                        />
                    </div>

                    <section className="rounded-lg border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <h3 className="text-lg font-bold text-gray-900 dark:text-gray-100">
                            Avance por trimestre
                        </h3>
                        <p className="mb-4 mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Las metas están programadas por trimestre, así que el corte
                            trimestral es el que corresponde al calendario real.
                        </p>
                        <QuarterlyChart quarters={quarters} />
                    </section>

                    <section className="overflow-hidden rounded-lg border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div className="border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                            <h3 className="text-lg font-bold text-gray-900 dark:text-gray-100">
                                Semáforo por dependencia
                            </h3>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Ordenado de menor a mayor cumplimiento: el tablero sirve
                                para encontrar rezago.
                            </p>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full text-sm">
                                <thead className="bg-gray-50 dark:bg-gray-900/40">
                                    <tr className="text-left">
                                        <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Dependencia</th>
                                        <th className="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Actividades</th>
                                        <th className="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Programado</th>
                                        <th className="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Ejecutado</th>
                                        <th className="w-64 px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Cumplimiento</th>
                                        <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Estatus</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {departments.map((department) => (
                                        <tr
                                            key={department.name}
                                            className="border-t border-gray-100 dark:border-gray-700"
                                        >
                                            <td className="px-6 py-3 font-medium text-gray-900 dark:text-gray-100">
                                                {department.department_id ? (
                                                    <Link
                                                        href={route('activities.department.show', department.department_id)}
                                                        className="hover:text-indigo-600 hover:underline dark:hover:text-indigo-400"
                                                    >
                                                        {department.name}
                                                    </Link>
                                                ) : (
                                                    department.name
                                                )}
                                            </td>
                                            <td className="px-6 py-3 text-right tabular-nums text-gray-600 dark:text-gray-400">
                                                {department.activities}
                                            </td>
                                            <td className="px-6 py-3 text-right tabular-nums text-gray-600 dark:text-gray-400">
                                                {nf.format(department.programmed)}
                                            </td>
                                            <td className="px-6 py-3 text-right tabular-nums text-gray-600 dark:text-gray-400">
                                                {nf.format(department.executed)}
                                            </td>
                                            <td className="px-6 py-3">
                                                <ComplianceBar
                                                    compliance={department.compliance}
                                                    status={department.status}
                                                />
                                            </td>
                                            <td className="px-6 py-3">
                                                <StatusBadge status={department.status} />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {lagging.length > 0 && (
                        <section className="overflow-hidden rounded-lg border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                            <div className="border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                                <h3 className="text-lg font-bold text-gray-900 dark:text-gray-100">
                                    Actividades en rezago
                                </h3>
                                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Con meta vencida y ejecución por debajo del 70%. Se
                                    muestran las {lagging.length} más rezagadas.
                                </p>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="min-w-full text-sm">
                                    <thead className="bg-gray-50 dark:bg-gray-900/40">
                                        <tr className="text-left">
                                            <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Actividad</th>
                                            <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Área</th>
                                            <th className="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Programado</th>
                                            <th className="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Ejecutado</th>
                                            <th className="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Cumpl.</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {lagging.map((row, index) => (
                                            <tr
                                                key={`${row.activity_name}-${index}`}
                                                className="border-t border-gray-100 dark:border-gray-700"
                                            >
                                                <td className="px-6 py-3 text-gray-900 dark:text-gray-100">
                                                    {row.activity_name}
                                                    <span className="block text-xs text-gray-500 dark:text-gray-400">
                                                        {row.department_name}
                                                    </span>
                                                </td>
                                                <td className="px-6 py-3 text-gray-600 dark:text-gray-400">
                                                    {row.unit_name}
                                                </td>
                                                <td className="px-6 py-3 text-right tabular-nums text-gray-600 dark:text-gray-400">
                                                    {nf.format(row.programmed)}
                                                </td>
                                                <td className="px-6 py-3 text-right tabular-nums text-gray-600 dark:text-gray-400">
                                                    {nf.format(row.executed)}
                                                </td>
                                                <td className="px-6 py-3 text-right font-semibold tabular-nums text-gray-900 dark:text-gray-100">
                                                    {row.compliance}%
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    )}

                    <p className="px-1 text-xs text-gray-500 dark:text-gray-400">
                        El avance considera únicamente los reportes validados por
                        Planeación. Los porcentajes no se limitan al 100%: rebasar la meta
                        es información real del ejercicio.
                    </p>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
