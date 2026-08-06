import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link, usePage } from '@inertiajs/react';
import QuarterlyChart from '@/Components/Viz/QuarterlyChart';
import { VIZ_STYLE } from '@/Components/Viz/palette';
import {
    ComplianceBar,
    StatTile,
    StatusBadge,
    nf,
} from '@/Components/Viz/Indicators';

export default function ProgressDepartment({ department, metrics }) {
    const { municipal_config } = usePage().props;
    const primaryColor = municipal_config?.primary_color || '#6366f1';
    const { summary, quarters, areas, month_name } = metrics;

    return (
        <PublicLayout
            title={department.name}
            subtitle={`Actividades comprometidas por esta dependencia y su avance con corte a ${month_name}.`}
            breadcrumb={
                <Link
                    href={route('public.progress.index')}
                    className="text-sm underline-offset-4 hover:underline"
                    style={{ color: primaryColor }}
                >
                    ← Todas las dependencias
                </Link>
            }
        >
            <Head title={`${department.name} — avance`} />
            <style>{VIZ_STYLE}</style>

            <div className="viz-root space-y-6">
                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <StatTile
                        label="Cumplimiento acumulado"
                        value={summary.compliance === null ? '—' : `${summary.compliance}%`}
                        caption={`${nf.format(summary.executed_to_date)} de ${nf.format(summary.programmed_to_date)} programado`}
                        accent={primaryColor}
                    />
                    <StatTile
                        label="Actividades con meta"
                        value={nf.format(summary.activities_with_target)}
                        caption={`de ${nf.format(summary.activities_total)} registradas`}
                    />
                    <StatTile
                        label="Áreas"
                        value={nf.format(areas.length)}
                        caption="unidades administrativas que reportan"
                    />
                    <StatTile
                        label="Reportes validados"
                        value={nf.format(summary.reports_validated)}
                        caption="cada uno con evidencia documental"
                    />
                </div>

                <section className="rounded-lg border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 className="text-lg font-bold text-gray-900 dark:text-gray-100">
                        Avance por trimestre
                    </h2>
                    <p className="mb-4 mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Un trimestre que todavía no cierra aparece como «no vencido».
                    </p>
                    <QuarterlyChart quarters={quarters} />
                </section>

                {areas.map((area) => (
                    <section
                        key={area.name}
                        className="overflow-hidden rounded-lg border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                            <div>
                                <h2 className="text-base font-bold text-gray-900 dark:text-gray-100">
                                    {area.name}
                                </h2>
                                <p className="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                                    {nf.format(area.executed)} de {nf.format(area.programmed)}{' '}
                                    programado
                                </p>
                            </div>
                            <StatusBadge status={area.status} />
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full text-sm">
                                <thead className="bg-gray-50 dark:bg-gray-900/40">
                                    <tr className="text-left">
                                        <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Actividad</th>
                                        <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Unidad de medida</th>
                                        <th className="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Programado</th>
                                        <th className="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Ejecutado</th>
                                        <th className="w-56 px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Cumplimiento</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {area.activities.map((activity) => (
                                        <tr
                                            key={activity.id}
                                            className="border-t border-gray-100 dark:border-gray-700"
                                        >
                                            <td className="px-6 py-3 text-gray-900 dark:text-gray-100">
                                                {activity.name}
                                            </td>
                                            <td className="px-6 py-3 text-gray-600 dark:text-gray-400">
                                                {activity.measurement_unit || '—'}
                                            </td>
                                            <td className="px-6 py-3 text-right tabular-nums text-gray-600 dark:text-gray-400">
                                                {nf.format(activity.programmed)}
                                            </td>
                                            <td className="px-6 py-3 text-right tabular-nums text-gray-600 dark:text-gray-400">
                                                {nf.format(activity.executed)}
                                            </td>
                                            <td className="px-6 py-3">
                                                <ComplianceBar
                                                    compliance={activity.compliance}
                                                    status={activity.status}
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                ))}
            </div>
        </PublicLayout>
    );
}
