import { Link, usePage } from '@inertiajs/react';

/**
 * Marco de las páginas abiertas al público. No hereda de AuthenticatedLayout
 * a propósito: aquí no hay menú, ni sesión, ni nada que sugiera que hace falta
 * una cuenta para consultar la información.
 */
export default function PublicLayout({ title, subtitle, breadcrumb, children }) {
    const { municipal_config, auth } = usePage().props;
    const primaryColor = municipal_config?.primary_color || '#6366f1';

    return (
        <div className="min-h-screen bg-gray-50 dark:bg-gray-900">
            <header className="border-b border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-5 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-4">
                        {municipal_config?.logo_url && (
                            <img
                                src={municipal_config.logo_url}
                                alt=""
                                className="h-12 w-auto object-contain"
                            />
                        )}
                        <div>
                            <p
                                className="text-lg font-bold leading-tight"
                                style={{ color: primaryColor }}
                            >
                                {municipal_config?.official_name || 'H. Ayuntamiento'}
                            </p>
                            {municipal_config?.administration_period && (
                                <p className="text-xs uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                    Administración {municipal_config.administration_period}
                                </p>
                            )}
                        </div>
                    </div>

                    <Link
                        href={auth?.user ? route('dashboard') : route('login')}
                        className="text-sm font-medium text-gray-500 underline-offset-4 hover:underline dark:text-gray-400"
                    >
                        {auth?.user ? 'Ir al panel' : 'Acceso del personal'}
                    </Link>
                </div>
            </header>

            <main className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                {breadcrumb && <div className="mb-4">{breadcrumb}</div>}

                <h1 className="text-2xl font-bold text-gray-900 dark:text-gray-100">
                    {title}
                </h1>
                {subtitle && (
                    <p className="mt-2 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
                        {subtitle}
                    </p>
                )}

                <div className="mt-8 space-y-6">{children}</div>
            </main>

            <footer className="mt-12 border-t border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                <div className="mx-auto max-w-7xl space-y-3 px-4 py-8 text-xs leading-relaxed text-gray-500 sm:px-6 lg:px-8 dark:text-gray-400">
                    <p>
                        <span className="font-semibold text-gray-700 dark:text-gray-300">
                            Cómo leer esta página.
                        </span>{' '}
                        El avance corresponde al Programa Anual de actividades del
                        ejercicio en curso y considera únicamente los reportes que la
                        Unidad de Información, Planeación, Programación y Evaluación ya
                        validó. Los porcentajes no se limitan al 100%: cuando una
                        dependencia rebasa su meta, se muestra tal cual.
                    </p>
                    <p>
                        Las constancias trimestrales emitidas por el sistema traen un
                        folio verificable en esta misma página, sin necesidad de cuenta.
                    </p>
                    {/*
                        La liga al código se queda aquí, no sólo en uippex.com: la
                        AGPL pide que a quien usa el sistema por la red se le
                        ofrezca el código fuente donde lo está usando. Mandarlo a
                        buscarlo a otro dominio no cumple con eso.

                        Lo que sí se movió al sitio central es la explicación de
                        qué es UIPPEX, que aquí sólo estorbaba.
                    */}
                    <p>
                        Publicado con UIPPEX. &copy; {new Date().getFullYear()}{' '}
                        {municipal_config?.official_name || 'H. Ayuntamiento'}. Código
                        fuente bajo licencia AGPL-3.0 en{' '}
                        <a
                            href="https://github.com/Goderlive/uippex"
                            target="_blank"
                            rel="noreferrer"
                            className="underline hover:text-gray-700 dark:hover:text-gray-300"
                        >
                            github.com/Goderlive/uippex
                        </a>
                        . Más información en{' '}
                        <a
                            href="https://uippex.com"
                            target="_blank"
                            rel="noreferrer"
                            className="underline hover:text-gray-700 dark:hover:text-gray-300"
                        >
                            uippex.com
                        </a>
                        .
                    </p>
                </div>
            </footer>
        </div>
    );
}
