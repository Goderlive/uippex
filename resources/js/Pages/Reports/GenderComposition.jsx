import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import CompositionBar, { CompositionLegend } from '@/Components/Viz/CompositionBar';
import { SEX_ORDER, VIZ_STYLE } from '@/Components/Viz/palette';

function StatTile({ label, value, caption }) {
    return (
        <div className="rounded-lg border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <p className="text-sm font-medium text-gray-500 dark:text-gray-400">{label}</p>
            <p className="mt-2 text-3xl font-bold text-gray-900 dark:text-gray-100">{value}</p>
            {caption && (
                <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">{caption}</p>
            )}
        </div>
    );
}

function BreakdownTable({ rows, labels }) {
    return (
        <div className="overflow-x-auto">
            <table className="min-w-full text-sm">
                <thead>
                    <tr className="border-b border-gray-200 text-left dark:border-gray-700">
                        <th className="py-2 pr-4 font-semibold text-gray-700 dark:text-gray-300">
                            Grupo
                        </th>
                        <th className="w-1/3 py-2 pr-4 font-semibold text-gray-700 dark:text-gray-300">
                            Composición
                        </th>
                        {SEX_ORDER.map((key) => (
                            <th
                                key={key}
                                className="py-2 pr-4 text-right font-semibold text-gray-700 dark:text-gray-300"
                            >
                                {labels[key]}
                            </th>
                        ))}
                        <th className="py-2 pr-4 text-right font-semibold text-gray-700 dark:text-gray-300">
                            Sin capturar
                        </th>
                        <th className="py-2 text-right font-semibold text-gray-700 dark:text-gray-300">
                            Total
                        </th>
                    </tr>
                </thead>
                <tbody className="tabular-nums">
                    {rows.map((row) => (
                        <tr
                            key={row.name}
                            className="border-b border-gray-100 last:border-0 dark:border-gray-800"
                        >
                            <td className="py-3 pr-4 font-medium text-gray-900 dark:text-gray-100">
                                {row.name}
                            </td>
                            <td className="py-3 pr-4">
                                <CompositionBar
                                    breakdown={row.breakdown}
                                    labels={labels}
                                    height={22}
                                />
                            </td>
                            {SEX_ORDER.map((key) => (
                                <td
                                    key={key}
                                    className="py-3 pr-4 text-right text-gray-700 dark:text-gray-300"
                                >
                                    {row.breakdown.counts[key]}
                                    {row.breakdown.percentages[key] !== null && (
                                        <span className="ml-1 text-xs text-gray-400">
                                            ({row.breakdown.percentages[key]}%)
                                        </span>
                                    )}
                                </td>
                            ))}
                            <td className="py-3 pr-4 text-right text-gray-500 dark:text-gray-400">
                                {row.breakdown.uncaptured}
                            </td>
                            <td className="py-3 text-right font-semibold text-gray-900 dark:text-gray-100">
                                {row.breakdown.total}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function Section({ title, description, children }) {
    return (
        <section className="rounded-lg border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h3 className="text-lg font-bold text-gray-900 dark:text-gray-100">{title}</h3>
            {description && (
                <p className="mt-1 mb-4 text-sm text-gray-500 dark:text-gray-400">
                    {description}
                </p>
            )}
            {children}
        </section>
    );
}

export default function GenderComposition({ report }) {
    const { holders, users, trainings, sex_labels: labels } = report;

    const gap = holders.leadership_gap;
    const gapCaption =
        gap === null
            ? 'Insuficientes datos capturados'
            : gap === 0
              ? 'Sin diferencia entre niveles'
              : gap > 0
                ? 'Mayor participación de mujeres en titularidades de dependencia'
                : 'Mayor participación de mujeres en titularidades de área';

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                        Composición por sexo
                    </h2>
                    <a
                        href={route('reports.gender.pdf')}
                        target="_blank"
                        rel="noopener"
                        className="rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-indigo-500"
                    >
                        Descargar PDF
                    </a>
                </div>
            }
        >
            <Head title="Composición por sexo" />
            <style>{VIZ_STYLE}</style>

            <div className="viz-root py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="grid grid-cols-1 gap-6 md:grid-cols-4">
                        <StatTile
                            label="Titularidades registradas"
                            value={holders.total.total}
                            caption={`${holders.total.coverage ?? 0}% con sexo capturado`}
                        />
                        <StatTile
                            label="Mujeres en titularidades"
                            value={
                                holders.total.percentages.mujer !== null
                                    ? `${holders.total.percentages.mujer}%`
                                    : '—'
                            }
                            caption={`${holders.total.counts.mujer} de ${holders.total.declared} con dato capturado`}
                        />
                        <StatTile
                            label="Brecha entre niveles"
                            value={gap === null ? '—' : `${gap > 0 ? '+' : ''}${gap} pp`}
                            caption={gapCaption}
                        />
                        <StatTile
                            label="Asistencias a capacitación"
                            value={trainings.attendances}
                            caption={`${trainings.sessions} sesiones · ${trainings.total_hours} horas`}
                        />
                    </div>

                    <div className="rounded-lg border border-gray-100 bg-white px-6 py-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <CompositionLegend labels={labels} />
                    </div>

                    <Section
                        title="Titularidades por nivel jerárquico"
                        description="Separar dependencia de área hace visible la brecha entre niveles de mando, que un total agregado esconde."
                    >
                        <BreakdownTable
                            labels={labels}
                            rows={[
                                { name: 'Titulares de dependencia', breakdown: holders.department },
                                { name: 'Titulares de área', breakdown: holders.area },
                                { name: 'Total', breakdown: holders.total },
                            ]}
                        />
                    </Section>

                    <Section
                        title="Personas usuarias del sistema"
                        description="Personal con cuenta activa, desglosado por rol de seguridad."
                    >
                        <BreakdownTable
                            labels={labels}
                            rows={[
                                ...Object.entries(users.by_role).map(([role, breakdown]) => ({
                                    name: role,
                                    breakdown,
                                })),
                                { name: 'Total', breakdown: users.total },
                            ]}
                        />
                    </Section>

                    <Section
                        title="Asistencia a capacitaciones"
                        description="Se contabilizan asistencias, no personas: quien asiste a dos sesiones cuenta dos veces, que es como se reportan las acciones de capacitación."
                    >
                        <BreakdownTable
                            labels={labels}
                            rows={[{ name: 'Padrón de asistentes', breakdown: trainings.composition }]}
                        />
                    </Section>

                    <p className="px-1 text-xs text-gray-500 dark:text-gray-400">
                        Los porcentajes se calculan sobre las personas con sexo capturado, no
                        sobre el total de registros. La cobertura de captura se reporta por
                        separado para que las cifras sean auditables. El dato es autodeclarado
                        y opcional.
                    </p>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
