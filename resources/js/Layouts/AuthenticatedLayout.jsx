import ApplicationLogo from '@/Components/ApplicationLogo';
import Dropdown from '@/Components/Dropdown';
import NavLink from '@/Components/NavLink';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink';
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function AuthenticatedLayout({ header, children }) {
    const { auth, premiumFeatures } = usePage().props;
    const user = auth.user;
    const isAdmin = user.roles?.some(r => r.name === 'Super-Admin');
    const canAccessSettings = user.roles?.some(r => r.name === 'Super-Admin' || r.name === 'PMD-Planeación');

    const [showingNavigationDropdown, setShowingNavigationDropdown] =
        useState(false);

    return (
        <div className="min-h-screen bg-gray-100 dark:bg-gray-900">
            <nav className="border-b border-gray-100 bg-white dark:border-gray-700 dark:bg-gray-800">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex h-16 justify-between">
                        <div className="flex">
                            <div className="flex shrink-0 items-center">
                                <Link href="/">
                                    <ApplicationLogo className="block h-9 w-auto fill-current text-gray-800 dark:text-gray-200" />
                                </Link>
                            </div>

                            <div className="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex z-50">
                                <NavLink
                                    href={route('dashboard')}
                                    active={route().current('dashboard')}
                                >
                                    Dashboard
                                </NavLink>
                                <div className="hidden sm:flex sm:items-center">
                                    <div className="relative">
                                        <Dropdown>
                                            <Dropdown.Trigger>
                                                <span className="inline-flex rounded-md h-full items-center">
                                                    <button
                                                        type="button"
                                                        className={`inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium leading-5 transition duration-150 ease-in-out focus:outline-none h-[64px] ${route().current('activities.*') || route().current('reconductions.*')
                                                            ? 'border-indigo-400 text-gray-900 dark:border-indigo-600 dark:text-gray-100'
                                                            : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:border-gray-700 dark:hover:text-gray-300'
                                                            }`}
                                                    >
                                                        Actividades
                                                        <svg
                                                            className="-me-0.5 ms-2 h-4 w-4"
                                                            xmlns="http://www.w3.org/2000/svg"
                                                            viewBox="0 0 20 20"
                                                            fill="currentColor"
                                                        >
                                                            <path
                                                                fillRule="evenodd"
                                                                d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                                clipRule="evenodd"
                                                            />
                                                        </svg>
                                                    </button>
                                                </span>
                                            </Dropdown.Trigger>

                                            <Dropdown.Content>
                                                <Dropdown.Link href={route('activities.index')}>
                                                    {user.roles?.some(r => r.name === 'Super-Admin' || r.name === 'PMD-Planeación') ? 'Ver los avances' : 'Reportar'}
                                                </Dropdown.Link>
                                                <Dropdown.Link href={route('reconductions.index')}>
                                                    Reconducciones
                                                </Dropdown.Link>
                                                {user.roles?.some(r => r.name === 'Super-Admin' || r.name === 'PMD-Planeación') && (
                                                    <Dropdown.Link href={route('activities.manage.index')}>
                                                        Administrar Programaciones
                                                    </Dropdown.Link>
                                                )}
                                            </Dropdown.Content>
                                        </Dropdown>
                                    </div>
                                </div>
                                <NavLink
                                    href="#"
                                    active={false}
                                >
                                    Indicadores
                                </NavLink>
                                <div className="hidden sm:flex sm:items-center">
                                    <div className="relative">
                                        <Dropdown>
                                            <Dropdown.Trigger>
                                                <span className="inline-flex rounded-md h-full items-center">
                                                    <button
                                                        type="button"
                                                        className={`inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium leading-5 transition duration-150 ease-in-out focus:outline-none h-[64px] ${route().current('departments.*') || route().current('directory.*') || route().current('trainings.*') || route().current('reports.*')
                                                            ? 'border-indigo-400 text-gray-900 dark:border-indigo-600 dark:text-gray-100'
                                                            : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:border-gray-700 dark:hover:text-gray-300'
                                                            }`}
                                                    >
                                                        Ajustes
                                                        <svg
                                                            className="-me-0.5 ms-2 h-4 w-4"
                                                            xmlns="http://www.w3.org/2000/svg"
                                                            viewBox="0 0 20 20"
                                                            fill="currentColor"
                                                        >
                                                            <path
                                                                fillRule="evenodd"
                                                                d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                                clipRule="evenodd"
                                                            />
                                                        </svg>
                                                    </button>
                                                </span>
                                            </Dropdown.Trigger>

                                            <Dropdown.Content>
                                                {canAccessSettings && (
                                                    <>
                                                        <Dropdown.Link href={route('users.index')}>
                                                            Usuarios
                                                        </Dropdown.Link>
                                                        <Dropdown.Link href={route('downloads.index')}>
                                                            Descargas
                                                        </Dropdown.Link>
                                                        <Dropdown.Link href={route('departments.index') ?? '#'}>
                                                            Dependencias
                                                        </Dropdown.Link>
                                                        <Dropdown.Link href={route('trainings.index')}>
                                                            Capacitaciones
                                                        </Dropdown.Link>
                                                        <Dropdown.Link href={route('reports.gender.index')}>
                                                            Composición por sexo
                                                        </Dropdown.Link>
                                                    </>
                                                )}
                                                <Dropdown.Link href={route('directory.index')}>
                                                    Nombres
                                                </Dropdown.Link>
                                                {isAdmin && premiumFeatures?.identity && (
                                                    <Dropdown.Link href={route('premium.configuration.edit')}>
                                                        Identidad
                                                    </Dropdown.Link>
                                                )}
                                            </Dropdown.Content>
                                        </Dropdown>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="hidden sm:ms-6 sm:flex sm:items-center">
                            <div className="relative ms-3">
                                <Dropdown>
                                    <Dropdown.Trigger>
                                        <span className="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                className="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none dark:bg-gray-800 dark:text-gray-400 dark:hover:text-gray-300"
                                            >
                                                <div className="flex flex-col items-end mr-2">
                                                    <span className="font-semibold">{user.name}</span>
                                                    <span className="text-[10px] uppercase tracking-wider text-gray-400">
                                                        {user.department?.name || 'Planeación Central'}
                                                    </span>
                                                </div>

                                                <svg
                                                    className="-me-0.5 ms-2 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fillRule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clipRule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </Dropdown.Trigger>

                                    <Dropdown.Content>
                                        <Dropdown.Link
                                            href={route('profile.edit')}
                                        >
                                            Profile
                                        </Dropdown.Link>
                                        <Dropdown.Link
                                            href={route('logout')}
                                            method="post"
                                            as="button"
                                        >
                                            Salir
                                        </Dropdown.Link>
                                    </Dropdown.Content>
                                </Dropdown>
                            </div>
                        </div>

                        <div className="-me-2 flex items-center sm:hidden">
                            <button
                                onClick={() =>
                                    setShowingNavigationDropdown(
                                        (previousState) => !previousState,
                                    )
                                }
                                className="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none dark:text-gray-500 dark:hover:bg-gray-900 dark:hover:text-gray-400 dark:focus:bg-gray-900 dark:focus:text-gray-400"
                            >
                                <svg
                                    className="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        className={
                                            !showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        className={
                                            showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    className={
                        (showingNavigationDropdown ? 'block' : 'hidden') +
                        ' sm:hidden'
                    }
                >
                    <div className="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink
                            href={route('dashboard')}
                            active={route().current('dashboard')}
                        >
                            Dashboard
                        </ResponsiveNavLink>
                        <div className="pt-2 pb-1 border-t border-gray-200 dark:border-gray-600 mt-2 text-xs font-semibold text-gray-500 uppercase tracking-widest px-4">
                            Actividades
                        </div>
                        <ResponsiveNavLink
                            href={route('activities.index')}
                            active={route().current('activities.*')}
                        >
                            {user.roles?.some(r => r.name === 'Super-Admin' || r.name === 'PMD-Planeación') ? 'Ver los avances' : 'Reportar'}
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            href={route('reconductions.index')}
                            active={route().current('reconductions.*')}
                        >
                            Reconducciones
                        </ResponsiveNavLink>
                        {user.roles?.some(r => r.name === 'Super-Admin' || r.name === 'PMD-Planeación') && (
                            <ResponsiveNavLink
                                href={route('activities.manage.index')}
                                active={route().current('activities.manage.*')}
                            >
                                Administrar Programaciones
                            </ResponsiveNavLink>
                        )}
                        <div className="pt-2 pb-1 border-t border-gray-200 dark:border-gray-600 mt-2 text-xs font-semibold text-gray-500 uppercase tracking-widest px-4">
                            Nuevas Secciones
                        </div>
                        <ResponsiveNavLink
                            href="#"
                            active={false}
                        >
                            Indicadores
                        </ResponsiveNavLink>
                        {canAccessSettings && (
                            <>
                                <ResponsiveNavLink
                                    href={route('users.index')}
                                    active={route().current('users.*')}
                                >
                                    Ajustes: Usuarios
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('downloads.index')}
                                    active={route().current('downloads.*')}
                                >
                                    Ajustes: Descargas
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('departments.index') ?? '#'}
                                    active={route().current('departments.*')}
                                >
                                    Ajustes: Dependencias
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('trainings.index')}
                                    active={route().current('trainings.*')}
                                >
                                    Ajustes: Capacitaciones
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('reports.gender.index')}
                                    active={route().current('reports.gender.*')}
                                >
                                    Ajustes: Composición por sexo
                                </ResponsiveNavLink>
                            </>
                        )}
                        <ResponsiveNavLink
                            href={route('directory.index')}
                            active={route().current('directory.*')}
                        >
                            Ajustes: Nombres
                        </ResponsiveNavLink>
                        {isAdmin && premiumFeatures?.identity && (
                            <ResponsiveNavLink
                                href={route('premium.configuration.edit')}
                                active={route().current('premium.configuration.*')}
                            >
                                Ajustes: Identidad
                            </ResponsiveNavLink>
                        )}
                    </div>

                    <div className="border-t border-gray-200 pb-1 pt-4 dark:border-gray-600">
                        <div className="px-4">
                            <div className="text-base font-medium text-gray-800 dark:text-gray-200">
                                {user.name}
                            </div>
                            <div className="text-sm font-medium text-gray-500">
                                {user.email}
                            </div>
                        </div>

                        <div className="mt-3 space-y-1">
                            <ResponsiveNavLink href={route('profile.edit')}>
                                Profile
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                method="post"
                                href={route('logout')}
                                as="button"
                            >
                                Log Out
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            {header && (
                <header className="bg-white shadow dark:bg-gray-800">
                    <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {header}
                    </div>
                </header>
            )}

            <main>{children}</main>
        </div>
    );
}
