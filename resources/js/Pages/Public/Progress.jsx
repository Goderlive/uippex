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

export default function Progress({ metrics }) {
    const { municipal_config } = usePage().props;
    const primaryColor = municipal_config?.primary_color || '#6366f1';
    const { summary, quarters, departments, month_name } = metrics;

    return (
        <PublicLayout
            title="Avance del Programa Anual"
            subtitle={`Qué se comprometió a hacer cada dependencia este año y cuánto lleva cumplido, con corte a ${month_name}. La información se actualiza conforme las dependencias reportan y Planeación valida.`}
        >
            <Head title="Consulta pública del avance" />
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
                        label="Dependencias"
                        value={nf.format(departments.length)}
                        caption="reportan avance en el sistema"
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
                        Las metas se programan por trimestre. Un trimestre que todavía no
                        cierra aparece como «no vencido»: su meta aún no es exigible.
                    </p>
                    <QuarterlyChart quarters={quarters} />
                </section>

                <section className="overflow-hidden rounded-lg border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div className="border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                        <h2 className="text-lg font-bold text-gray-900 dark:text-gray-100">
                            Avance por dependencia
                        </h2>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Ordenado de menor a mayor cumplimiento. Da clic en una
                            dependencia para ver sus actividades una por una.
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
                                                    href={route('public.progress.department', department.department_id)}
                                                    className="underline-offset-4 hover:underline"
                                                    style={{ color: primaryColor }}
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
            </div>
        </PublicLayout>
    );
}
