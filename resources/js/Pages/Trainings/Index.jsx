import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm, router } from '@inertiajs/react';
import Modal from '@/Components/Modal';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';

const MODALITY_LABELS = {
    presencial: 'Presencial',
    virtual: 'Virtual',
    mixta: 'Mixta',
};

export default function TrainingsIndex({ sessions, modalities, flash }) {
    const [isModalOpen, setIsModalOpen] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        title: '',
        description: '',
        session_date: '',
        modality: 'presencial',
        instructor: '',
        duration_hours: '',
        location: '',
    });

    const closeModal = () => {
        setIsModalOpen(false);
        reset();
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('trainings.store'), { onSuccess: closeModal });
    };

    const destroy = (session) => {
        router.delete(route('trainings.destroy', session.id), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                        Acciones de capacitación
                    </h2>
                    <PrimaryButton onClick={() => setIsModalOpen(true)}>
                        Registrar capacitación
                    </PrimaryButton>
                </div>
            }
        >
            <Head title="Capacitaciones" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    {flash?.message && (
                        <div className="mb-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm font-medium text-green-700">
                            {flash.message}
                        </div>
                    )}

                    <div className="overflow-hidden rounded-lg border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        {sessions.length === 0 ? (
                            <div className="p-10 text-center text-gray-500 dark:text-gray-400">
                                <p className="font-medium">Aún no hay capacitaciones registradas.</p>
                                <p className="mt-1 text-sm">
                                    El padrón de asistentes es la evidencia documental de las
                                    acciones de capacitación.
                                </p>
                            </div>
                        ) : (
                            <table className="min-w-full text-sm">
                                <thead className="bg-gray-50 dark:bg-gray-900/40">
                                    <tr className="text-left">
                                        <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Capacitación</th>
                                        <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Fecha</th>
                                        <th className="px-6 py-3 font-semibold text-gray-700 dark:text-gray-300">Modalidad</th>
                                        <th className="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Horas</th>
                                        <th className="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Asistentes</th>
                                        <th className="px-6 py-3" />
                                    </tr>
                                </thead>
                                <tbody>
                                    {sessions.map((session) => (
                                        <tr
                                            key={session.id}
                                            className="border-t border-gray-100 dark:border-gray-700"
                                        >
                                            <td className="px-6 py-4">
                                                <Link
                                                    href={route('trainings.show', session.id)}
                                                    className="font-semibold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400"
                                                >
                                                    {session.title}
                                                </Link>
                                                {session.instructor && (
                                                    <p className="text-xs text-gray-500 dark:text-gray-400">
                                                        Impartida por {session.instructor}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-6 py-4 tabular-nums text-gray-700 dark:text-gray-300">
                                                {session.session_date?.slice(0, 10)}
                                            </td>
                                            <td className="px-6 py-4 text-gray-700 dark:text-gray-300">
                                                {MODALITY_LABELS[session.modality] ?? session.modality}
                                            </td>
                                            <td className="px-6 py-4 text-right tabular-nums text-gray-700 dark:text-gray-300">
                                                {session.duration_hours ?? '—'}
                                            </td>
                                            <td className="px-6 py-4 text-right tabular-nums font-semibold text-gray-900 dark:text-gray-100">
                                                {session.attendees_count}
                                            </td>
                                            <td className="px-6 py-4 text-right">
                                                <button
                                                    onClick={() => destroy(session)}
                                                    className="text-xs font-semibold text-red-600 hover:text-red-800"
                                                >
                                                    Eliminar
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

            <Modal show={isModalOpen} onClose={closeModal} maxWidth="lg">
                <form onSubmit={submit} className="space-y-5 p-6">
                    <h2 className="text-xl font-bold text-gray-900">Registrar capacitación</h2>

                    <div>
                        <InputLabel htmlFor="title" value="Nombre de la capacitación" />
                        <TextInput
                            id="title"
                            className="mt-1 block w-full"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            required
                        />
                        <InputError message={errors.title} className="mt-2" />
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel htmlFor="session_date" value="Fecha" />
                            <TextInput
                                id="session_date"
                                type="date"
                                className="mt-1 block w-full"
                                value={data.session_date}
                                onChange={(e) => setData('session_date', e.target.value)}
                                required
                            />
                            <InputError message={errors.session_date} className="mt-2" />
                        </div>

                        <div>
                            <InputLabel htmlFor="modality" value="Modalidad" />
                            <select
                                id="modality"
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                value={data.modality}
                                onChange={(e) => setData('modality', e.target.value)}
                            >
                                {modalities.map((modality) => (
                                    <option key={modality} value={modality}>
                                        {MODALITY_LABELS[modality] ?? modality}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.modality} className="mt-2" />
                        </div>

                        <div>
                            <InputLabel htmlFor="instructor" value="Persona instructora" />
                            <TextInput
                                id="instructor"
                                className="mt-1 block w-full"
                                value={data.instructor}
                                onChange={(e) => setData('instructor', e.target.value)}
                            />
                            <InputError message={errors.instructor} className="mt-2" />
                        </div>

                        <div>
                            <InputLabel htmlFor="duration_hours" value="Duración (horas)" />
                            <TextInput
                                id="duration_hours"
                                type="number"
                                step="0.5"
                                min="0"
                                className="mt-1 block w-full"
                                value={data.duration_hours}
                                onChange={(e) => setData('duration_hours', e.target.value)}
                            />
                            <InputError message={errors.duration_hours} className="mt-2" />
                        </div>
                    </div>

                    <div>
                        <InputLabel htmlFor="location" value="Sede o plataforma" />
                        <TextInput
                            id="location"
                            className="mt-1 block w-full"
                            value={data.location}
                            onChange={(e) => setData('location', e.target.value)}
                        />
                        <InputError message={errors.location} className="mt-2" />
                    </div>

                    <div>
                        <InputLabel htmlFor="description" value="Objetivo o contenido" />
                        <textarea
                            id="description"
                            rows={3}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                        />
                        <InputError message={errors.description} className="mt-2" />
                    </div>

                    <div className="flex justify-end space-x-3 border-t border-gray-200 pt-4">
                        <SecondaryButton onClick={closeModal} disabled={processing} type="button">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton disabled={processing}>Guardar</PrimaryButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
