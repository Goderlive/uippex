import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm, router } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import SexSelect from '@/Components/SexSelect';

export default function TrainingShow({ session, departments, sex_options, flash }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        full_name: '',
        sex: '',
        position_title: '',
        department_id: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('trainings.attendees.store', session.id), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    const removeAttendee = (attendee) => {
        router.delete(route('trainings.attendees.destroy', [session.id, attendee.id]), {
            preserveScroll: true,
        });
    };

    const sexLabel = (value) =>
        sex_options.find((option) => option.value === value)?.label ?? 'Sin capturar';

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <Link
                        href={route('trainings.index')}
                        className="text-sm text-indigo-600 hover:text-indigo-800 dark:text-indigo-400"
                    >
                        ← Capacitaciones
                    </Link>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                        {session.title}
                    </h2>
                </div>
            }
        >
            <Head title={session.title} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    {flash?.message && (
                        <div className="rounded-lg border border-green-200 bg-green-50 p-4 text-sm font-medium text-green-700">
                            {flash.message}
                        </div>
                    )}

                    <div className="rounded-lg border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <dl className="grid grid-cols-2 gap-4 text-sm md:grid-cols-4">
                            <div>
                                <dt className="text-gray-500 dark:text-gray-400">Fecha</dt>
                                <dd className="font-semibold text-gray-900 dark:text-gray-100">
                                    {session.session_date?.slice(0, 10)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-gray-500 dark:text-gray-400">Modalidad</dt>
                                <dd className="font-semibold capitalize text-gray-900 dark:text-gray-100">
                                    {session.modality}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-gray-500 dark:text-gray-400">Duración</dt>
                                <dd className="font-semibold text-gray-900 dark:text-gray-100">
                                    {session.duration_hours ? `${session.duration_hours} h` : '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-gray-500 dark:text-gray-400">Sede</dt>
                                <dd className="font-semibold text-gray-900 dark:text-gray-100">
                                    {session.location || '—'}
                                </dd>
                            </div>
                        </dl>
                        {session.description && (
                            <p className="mt-4 border-t border-gray-100 pt-4 text-sm text-gray-600 dark:border-gray-700 dark:text-gray-300">
                                {session.description}
                            </p>
                        )}
                    </div>

                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <form
                            onSubmit={submit}
                            className="space-y-4 rounded-lg border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800"
                        >
                            <h3 className="font-bold text-gray-900 dark:text-gray-100">
                                Agregar asistente
                            </h3>

                            <div>
                                <InputLabel htmlFor="full_name" value="Nombre completo" />
                                <TextInput
                                    id="full_name"
                                    className="mt-1 block w-full"
                                    value={data.full_name}
                                    onChange={(e) => setData('full_name', e.target.value)}
                                    required
                                />
                                <InputError message={errors.full_name} className="mt-2" />
                            </div>

                            <SexSelect
                                value={data.sex}
                                options={sex_options}
                                onChange={(value) => setData('sex', value)}
                                error={errors.sex}
                                hint={null}
                            />

                            <div>
                                <InputLabel htmlFor="position_title" value="Cargo" />
                                <TextInput
                                    id="position_title"
                                    className="mt-1 block w-full"
                                    value={data.position_title}
                                    onChange={(e) => setData('position_title', e.target.value)}
                                />
                                <InputError message={errors.position_title} className="mt-2" />
                            </div>

                            <div>
                                <InputLabel htmlFor="department_id" value="Dependencia" />
                                <select
                                    id="department_id"
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                    value={data.department_id}
                                    onChange={(e) => setData('department_id', e.target.value)}
                                >
                                    <option value="">-- Sin especificar --</option>
                                    {departments.map((department) => (
                                        <option key={department.id} value={department.id}>
                                            {department.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.department_id} className="mt-2" />
                            </div>

                            <PrimaryButton disabled={processing} className="w-full justify-center">
                                Agregar
                            </PrimaryButton>
                        </form>

                        <div className="overflow-hidden rounded-lg border border-gray-100 bg-white shadow-sm lg:col-span-2 dark:border-gray-700 dark:bg-gray-800">
                            <div className="border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                                <h3 className="font-bold text-gray-900 dark:text-gray-100">
                                    Lista de asistencia
                                    <span className="ml-2 text-sm font-normal text-gray-500 dark:text-gray-400">
                                        {session.attendees.length} persona
                                        {session.attendees.length === 1 ? '' : 's'}
                                    </span>
                                </h3>
                            </div>

                            {session.attendees.length === 0 ? (
                                <p className="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Sin asistentes capturados.
                                </p>
                            ) : (
                                <table className="min-w-full text-sm">
                                    <thead className="bg-gray-50 dark:bg-gray-900/40">
                                        <tr className="text-left">
                                            <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Nombre</th>
                                            <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Sexo</th>
                                            <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Cargo</th>
                                            <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Dependencia</th>
                                            <th className="px-6 py-3" />
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {session.attendees.map((attendee) => (
                                            <tr
                                                key={attendee.id}
                                                className="border-t border-gray-100 dark:border-gray-700"
                                            >
                                                <td className="px-6 py-3 font-medium text-gray-900 dark:text-gray-100">
                                                    {attendee.full_name}
                                                </td>
                                                <td className="px-6 py-3 text-gray-700 dark:text-gray-300">
                                                    {sexLabel(attendee.sex)}
                                                </td>
                                                <td className="px-6 py-3 text-gray-700 dark:text-gray-300">
                                                    {attendee.position_title || '—'}
                                                </td>
                                                <td className="px-6 py-3 text-gray-700 dark:text-gray-300">
                                                    {attendee.department?.name || '—'}
                                                </td>
                                                <td className="px-6 py-3 text-right">
                                                    <button
                                                        onClick={() => removeAttendee(attendee)}
                                                        className="text-xs font-semibold text-red-600 hover:text-red-800"
                                                    >
                                                        Quitar
                                                    </button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
