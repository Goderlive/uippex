import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';

const TOLERANCIA = 0.005;
const ORDINAL = { 1: '1º', 2: '2º', 3: '3º', 4: '4º' };

const fmt = (v) => {
    const n = Number(v);
    if (!Number.isFinite(n)) return '—';
    return n.toLocaleString('es-MX', { maximumFractionDigits: 2, minimumFractionDigits: Number.isInteger(n) ? 0 : 2 });
};

const aNumero = (v) => {
    if (v === '' || v === null || v === undefined) return NaN;
    return Number(String(v).replace(/[,\s]/g, ''));
};

const TIPOS = {
    existente: { texto: 'Modificada', clase: 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200' },
    nueva: { texto: 'Nueva', clase: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' },
    conflicto_nombre: { texto: 'Nombre distinto', clase: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200' },
    duplicada: { texto: 'Duplicada en el sistema', clase: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200' },
};

export default function ImportadorAvances({ ejercicio, vista, folio }) {
    const { flash = {} } = usePage().props;

    return (
        <AuthenticatedLayout
            header={<h2 className="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Importador de avances trimestrales</h2>}
        >
            <Head title="Importar avances" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    {flash.message && (
                        <div className="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded" role="alert">
                            {flash.message}
                        </div>
                    )}

                    {vista ? <VistaPrevia vista={vista} folio={folio} /> : <Subir ejercicio={ejercicio} />}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function Subir({ ejercicio }) {
    const { data, setData, post, processing, errors } = useForm({
        trimestre_1: null,
        trimestre_2: null,
        trimestre_3: null,
        trimestre_4: null,
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('settings.import-avances.store'), { forceFormData: true });
    };

    const alguno = [1, 2, 3, 4].some((t) => data[`trimestre_${t}`]);

    return (
        <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-gray-900 dark:text-gray-100">
            <h3 className="text-lg font-medium mb-2">Avances {ejercicio} desde los TXT del OSFEM</h3>
            <div className="text-sm text-gray-600 dark:text-gray-400 space-y-2 mb-6 max-w-3xl">
                <p>
                    Sube los TXT de avance (<span className="font-mono">ATMAP…</span>) de los trimestres que tengas, tal como los
                    entrega el sistema: no hace falta limpiarlos. <strong>El último trimestre manda</strong>: de él salen la meta
                    anual, el acumulado, las altas y las bajas. Los anteriores sirven para repartir cada trimestre.
                </p>
                <p>
                    Antes de guardar verás una vista previa. Lo que cuadre con el sistema pasa directo; lo demás tendrás que
                    revisarlo y escribir cómo quedó.
                </p>
                <p>
                    Necesita la programación ya cargada en el{' '}
                    <Link href={route('settings.import-txt')} className="text-indigo-600 dark:text-indigo-400 underline">importador TXT</Link>.
                    Pensado para sistemas nuevos: <strong>los avances capturados a mano en el ejercicio se borrarán</strong>.
                </p>
            </div>

            {errors.archivos && (
                <p className="mb-4 text-sm text-red-600 dark:text-red-400">{errors.archivos}</p>
            )}

            <form onSubmit={submit} className="space-y-4 max-w-3xl">
                <div className="grid sm:grid-cols-2 gap-4">
                    {[1, 2, 3, 4].map((t) => {
                        const campo = `trimestre_${t}`;
                        return (
                            <label key={t} className="block border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-md p-4 cursor-pointer hover:border-indigo-400">
                                <span className="block text-sm font-medium">{ORDINAL[t]} trimestre</span>
                                <span className="block text-xs text-gray-500 dark:text-gray-400 mb-2">
                                    ATMAP····{ejercicio}{String(t * 3).padStart(2, '0')}.TXT
                                </span>
                                <input
                                    type="file"
                                    accept=".txt,.TXT"
                                    className="block w-full text-sm text-gray-600 dark:text-gray-300 file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:bg-indigo-50 file:text-indigo-700 dark:file:bg-gray-700 dark:file:text-gray-200"
                                    onChange={(e) => setData(campo, e.target.files[0] ?? null)}
                                />
                                {errors[campo] && <span className="block mt-2 text-sm text-red-600 dark:text-red-400">{errors[campo]}</span>}
                            </label>
                        );
                    })}
                </div>

                <div className="flex justify-end">
                    <button
                        type="submit"
                        disabled={processing || !alguno}
                        className="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 disabled:opacity-50"
                    >
                        {processing ? 'Leyendo…' : 'Ver vista previa'}
                    </button>
                </div>
            </form>
        </div>
    );
}

function validar(a, captura, ultimo) {
    const problemas = [];
    const prog = [1, 2, 3, 4].map((t) => aNumero(captura.programado[t]));
    const alc = Array.from({ length: ultimo }, (_, i) => aNumero(captura.alcanzado[i + 1]));

    if (prog.some((v) => !Number.isFinite(v)) || alc.some((v) => !Number.isFinite(v))) {
        problemas.push('Llena todas las casillas con cantidades.');
        return problemas;
    }
    if (prog.some((v) => v < 0) || alc.some((v) => v < 0)) problemas.push('No puede haber cantidades negativas.');

    const sumaProg = prog.reduce((s, v) => s + v, 0);
    if (Math.abs(sumaProg - a.meta_anual) > TOLERANCIA) {
        problemas.push(`Lo programado suma ${fmt(sumaProg)} y la meta anual es ${fmt(a.meta_anual)}.`);
    }
    const sumaAlc = alc.reduce((s, v) => s + v, 0);
    if (Math.abs(sumaAlc - a.acumulado) > TOLERANCIA) {
        problemas.push(`Lo alcanzado suma ${fmt(sumaAlc)} y el acumulado es ${fmt(a.acumulado)}.`);
    }
    if (a.tipo === 'duplicada') problemas.push(a.motivos[0]);
    if (a.tipo === 'conflicto_nombre' && !captura.misma) problemas.push('Indica si es la misma actividad o una distinta.');
    const pideNombre = a.tipo === 'nueva' || (a.tipo === 'conflicto_nombre' && captura.misma === 'no');
    if (pideNombre && !String(captura.nombre ?? '').trim()) problemas.push('Falta el nombre.');

    return problemas;
}

function VistaPrevia({ vista, folio }) {
    const { errors } = usePage().props;
    const ultimo = vista.ultimo_trimestre;
    const porRevisar = vista.actividades.filter((a) => a.revisar);
    const cuadran = vista.actividades.filter((a) => !a.revisar);

    const [capturas, setCapturas] = useState(() => {
        const inicial = {};
        porRevisar.forEach((a) => {
            inicial[a.clave] = {
                programado: { ...a.propuesta.programado },
                alcanzado: { ...a.propuesta.alcanzado },
                nombre: a.nombre_txt,
                misma: null,
            };
        });
        return inicial;
    });
    const [bajas, setBajas] = useState(() => vista.bajas.map((b) => b.id));
    const [filtro, setFiltro] = useState('todas');
    const [verCuadran, setVerCuadran] = useState(false);
    const [enviando, setEnviando] = useState(false);

    const problemas = useMemo(() => {
        const p = {};
        porRevisar.forEach((a) => {
            const lista = validar(a, capturas[a.clave], ultimo);
            if (lista.length) p[a.clave] = lista;
        });
        return p;
    }, [capturas]);
    const pendientes = Object.keys(problemas).length;

    const actualizar = (clave, cambio) =>
        setCapturas((prev) => ({ ...prev, [clave]: { ...prev[clave], ...cambio } }));

    const filtros = {
        todas: porRevisar,
        nueva: porRevisar.filter((a) => a.tipo === 'nueva'),
        existente: porRevisar.filter((a) => a.tipo === 'existente'),
        otros: porRevisar.filter((a) => a.tipo === 'conflicto_nombre' || a.tipo === 'duplicada'),
        pendientes: porRevisar.filter((a) => problemas[a.clave]),
    };
    const visibles = filtros[filtro];

    const confirmar = () => {
        setEnviando(true);
        router.post(
            route('settings.import-avances.confirm', folio),
            { actividades: capturas, bajas },
            // Si el servidor rechaza algo, conservar lo capturado en las casillas.
            { preserveScroll: true, preserveState: 'errors', onFinish: () => setEnviando(false) },
        );
    };

    const erroresServidor = Object.entries(errors).filter(([k]) => !k.startsWith('actividades.'));
    const capturados = vista.avances_capturados;

    return (
        <>
            <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-gray-900 dark:text-gray-100">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 className="text-lg font-medium">Vista previa · avances {vista.ejercicio} al {ORDINAL[ultimo]} trimestre</h3>
                        <ul className="mt-2 text-sm text-gray-600 dark:text-gray-400 space-y-1">
                            {Object.entries(vista.archivos).map(([t, a]) => (
                                <li key={t}>
                                    <span className="font-medium">{ORDINAL[t]} trimestre:</span> <span className="font-mono">{a.nombre}</span> · {a.actividades} actividades
                                    {a.lineas_saltadas > 0 && <span className="text-gray-500"> · {a.lineas_saltadas} líneas sin datos ignoradas</span>}
                                </li>
                            ))}
                        </ul>
                    </div>
                    <Link href={route('settings.import-avances')} className="text-sm text-indigo-600 dark:text-indigo-400 underline">
                        Subir otros archivos
                    </Link>
                </div>

                <dl className="mt-6 grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <Cifra titulo="Cuadran" valor={vista.resumen.cuadran} nota="pasan directo" />
                    <Cifra titulo="Por revisar" valor={vista.resumen.revisar} nota={pendientes ? `${pendientes} sin resolver` : 'todas resueltas'} alerta={pendientes > 0} />
                    <Cifra titulo="Nuevas" valor={vista.resumen.nuevas} nota="se darán de alta" />
                    <Cifra titulo="Bajas" valor={vista.resumen.bajas} nota="no vienen en el TXT" />
                </dl>

                {capturados.total > 0 && (
                    <div className="mt-6 bg-red-50 dark:bg-red-900/20 border border-red-300 dark:border-red-800 text-red-900 dark:text-red-200 px-4 py-3 rounded text-sm">
                        <p className="font-semibold">
                            Se borrarán {capturados.total} avances ya capturados en el ejercicio
                            {capturados.validados > 0 && ` (${capturados.validados} validados)`}
                            {capturados.con_evidencia > 0 && `, con ${capturados.con_evidencia} fotos de evidencia`}.
                        </p>
                        <p className="mt-1">
                            Por mes: {Object.entries(capturados.por_mes).map(([m, n]) => `${m}: ${n}`).join(' · ')}. Se sustituyen por lo del TXT.
                        </p>
                    </div>
                )}

                {erroresServidor.length > 0 && (
                    <div className="mt-4 text-sm text-red-600 dark:text-red-400">
                        {erroresServidor.map(([k, m]) => <p key={k}>{m}</p>)}
                    </div>
                )}
            </div>

            {porRevisar.length > 0 && (
                <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-gray-900 dark:text-gray-100">
                    <h3 className="text-lg font-medium">Por revisar</h3>
                    <p className="text-sm text-gray-600 dark:text-gray-400 mt-1 max-w-3xl">
                        Las casillas vienen llenas con lo que dicen los TXT. Corrige lo que haga falta: lo programado tiene que sumar la
                        meta anual modificada y lo alcanzado, el acumulado del {ORDINAL[ultimo]} trimestre.
                    </p>

                    <div className="mt-4 flex flex-wrap gap-2 text-sm">
                        {[
                            ['todas', 'Todas'],
                            ['pendientes', 'Sin resolver'],
                            ['nueva', 'Nuevas'],
                            ['existente', 'Modificadas'],
                            ['otros', 'Conflictos'],
                        ].map(([k, t]) => (
                            <button
                                key={k}
                                type="button"
                                onClick={() => setFiltro(k)}
                                className={`px-3 py-1 rounded-full border ${filtro === k ? 'bg-indigo-600 border-indigo-600 text-white' : 'border-gray-300 dark:border-gray-600'}`}
                            >
                                {t} ({filtros[k].length})
                            </button>
                        ))}
                    </div>

                    <div className="mt-4 space-y-4">
                        {visibles.map((a) => (
                            <Tarjeta
                                key={a.clave}
                                a={a}
                                ultimo={ultimo}
                                captura={capturas[a.clave]}
                                problemas={problemas[a.clave] ?? []}
                                errorServidor={errors[`actividades.${a.clave}`]}
                                onChange={(cambio) => actualizar(a.clave, cambio)}
                            />
                        ))}
                        {visibles.length === 0 && <p className="text-sm text-gray-500">Nada en este filtro.</p>}
                    </div>
                </div>
            )}

            {vista.bajas.length > 0 && (
                <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-gray-900 dark:text-gray-100">
                    <h3 className="text-lg font-medium">Bajas</h3>
                    <p className="text-sm text-gray-600 dark:text-gray-400 mt-1">
                        Están en el sistema pero no en el TXT del {ORDINAL[ultimo]} trimestre. Las marcadas se dan de baja (borrado suave,
                        recuperable); las desmarcadas se quedan, sin avance.
                    </p>
                    <ul className="mt-4 divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                        {vista.bajas.map((b) => (
                            <li key={b.id} className="py-2 flex items-start gap-3">
                                <input
                                    type="checkbox"
                                    className="mt-1 rounded border-gray-300 text-indigo-600"
                                    checked={bajas.includes(b.id)}
                                    onChange={(e) => setBajas((prev) => (e.target.checked ? [...prev, b.id] : prev.filter((x) => x !== b.id)))}
                                />
                                <div>
                                    <p className="font-medium">{b.nombre}</p>
                                    <p className="text-gray-500 dark:text-gray-400">
                                        {b.unidad} · meta {fmt(b.meta_anual)} · {b.motivo}
                                    </p>
                                </div>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {cuadran.length > 0 && (
                <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-gray-900 dark:text-gray-100">
                    <button type="button" onClick={() => setVerCuadran(!verCuadran)} className="flex w-full items-center justify-between text-left">
                        <h3 className="text-lg font-medium">Cuadran ({cuadran.length})</h3>
                        <span className="text-sm text-indigo-600 dark:text-indigo-400">{verCuadran ? 'Ocultar' : 'Ver detalle'}</span>
                    </button>
                    <p className="text-sm text-gray-600 dark:text-gray-400 mt-1">
                        Su programación coincide con el sistema y el acumulado cuadra con cada trimestre. Se cargan tal cual.
                    </p>
                    {verCuadran && <TablaCuadran actividades={cuadran} ultimo={ultimo} />}
                </div>
            )}

            <div className="sticky bottom-0 bg-white/95 dark:bg-gray-800/95 backdrop-blur border-t border-gray-200 dark:border-gray-700 shadow sm:rounded-lg p-4 flex flex-wrap items-center justify-between gap-3 text-gray-900 dark:text-gray-100">
                <p className="text-sm">
                    {pendientes > 0
                        ? <span className="text-amber-700 dark:text-amber-300">Faltan {pendientes} actividades por resolver.</span>
                        : <span>Todo listo. Al confirmar, los avances quedan <strong>validados a tu nombre</strong>.</span>}
                </p>
                <button
                    type="button"
                    onClick={confirmar}
                    disabled={pendientes > 0 || enviando}
                    className="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 disabled:opacity-50"
                >
                    {enviando ? 'Cargando…' : 'Confirmar carga'}
                </button>
            </div>
        </>
    );
}

function Cifra({ titulo, valor, nota, alerta = false }) {
    return (
        <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-3">
            <dt className="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">{titulo}</dt>
            <dd className="text-2xl font-semibold">{valor}</dd>
            <dd className={`text-xs ${alerta ? 'text-amber-700 dark:text-amber-300' : 'text-gray-500 dark:text-gray-400'}`}>{nota}</dd>
        </div>
    );
}

function Casilla({ valor, onChange, invalida }) {
    return (
        <input
            type="text"
            inputMode="decimal"
            value={valor ?? ''}
            onChange={(e) => onChange(e.target.value)}
            className={`w-24 rounded border px-2 py-1 text-right text-sm dark:bg-gray-900 ${invalida ? 'border-red-400' : 'border-gray-300 dark:border-gray-600'}`}
        />
    );
}

function Tarjeta({ a, ultimo, captura, problemas, errorServidor, onChange }) {
    const tipo = TIPOS[a.tipo];
    const trimestresTxt = Object.keys(a.archivos).map(Number);
    const sumaProg = [1, 2, 3, 4].reduce((s, t) => s + (aNumero(captura.programado[t]) || 0), 0);
    const sumaAlc = Array.from({ length: ultimo }, (_, i) => aNumero(captura.alcanzado[i + 1]) || 0).reduce((s, v) => s + v, 0);
    const progOk = Math.abs(sumaProg - a.meta_anual) <= TOLERANCIA;
    const alcOk = Math.abs(sumaAlc - a.acumulado) <= TOLERANCIA;
    const pideNombre = a.tipo === 'nueva' || (a.tipo === 'conflicto_nombre' && captura.misma === 'no');
    const resuelta = problemas.length === 0;

    const setProg = (t, v) => onChange({ programado: { ...captura.programado, [t]: v } });
    const setAlc = (t, v) => onChange({ alcanzado: { ...captura.alcanzado, [t]: v } });

    return (
        <div className={`rounded-lg border p-4 ${resuelta ? 'border-emerald-300 dark:border-emerald-800' : 'border-amber-300 dark:border-amber-700'}`}>
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <p className="text-xs font-mono text-gray-500 dark:text-gray-400">{a.codigo}</p>
                    <p className="font-medium">{a.sistema && a.tipo === 'existente' ? a.sistema.nombre : a.nombre_txt}</p>
                    <p className="text-xs text-gray-500 dark:text-gray-400">
                        {a.unidad_medida} · meta anual modificada <strong>{fmt(a.meta_anual)}</strong> · acumulado <strong>{fmt(a.acumulado)}</strong>
                        {a.sistema && <> · {a.sistema.unidad}</>}
                    </p>
                </div>
                <span className={`text-xs px-2 py-0.5 rounded-full ${tipo.clase}`}>{tipo.texto}</span>
            </div>

            <ul className="mt-3 space-y-1 text-sm">
                {a.motivos.map((m, i) => <li key={`m${i}`} className="text-amber-800 dark:text-amber-200">• {m}</li>)}
                {a.avisos.map((m, i) => <li key={`a${i}`} className="text-gray-600 dark:text-gray-400">ⓘ {m}</li>)}
            </ul>

            {a.tipo === 'conflicto_nombre' && (
                <div className="mt-3 text-sm space-y-2">
                    <p><span className="text-gray-500">En el sistema:</span> {a.sistema.nombre}</p>
                    <p><span className="text-gray-500">En el TXT:</span> {a.nombre_txt}</p>
                    <div className="flex flex-wrap gap-4">
                        <label className="flex items-center gap-2">
                            <input type="radio" checked={captura.misma === 'si'} onChange={() => onChange({ misma: 'si' })} />
                            Es la misma (se actualiza, conserva su nombre)
                        </label>
                        <label className="flex items-center gap-2">
                            <input type="radio" checked={captura.misma === 'no'} onChange={() => onChange({ misma: 'no' })} />
                            Es distinta (baja a la del sistema y alta a esta)
                        </label>
                    </div>
                </div>
            )}

            {pideNombre && (
                <div className="mt-3">
                    <label className="block text-sm">
                        <span className="text-gray-600 dark:text-gray-300">Nombre con que se dará de alta</span>
                        {a.posible_recorte && (
                            <span className="ml-2 text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">
                                posiblemente recortado
                            </span>
                        )}
                        <textarea
                            rows={2}
                            maxLength={240}
                            value={captura.nombre}
                            onChange={(e) => onChange({ nombre: e.target.value })}
                            className="mt-1 w-full rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-900 px-2 py-1 text-sm"
                        />
                    </label>
                </div>
            )}

            <div className="mt-3 overflow-x-auto">
                <table className="text-sm">
                    <thead>
                        <tr className="text-xs text-gray-500 dark:text-gray-400">
                            <th className="text-left pr-4 font-normal"></th>
                            {[1, 2, 3, 4].map((t) => <th key={t} className="px-1 text-right font-normal">{ORDINAL[t]}</th>)}
                            <th className="pl-3 text-right font-normal">Suma</th>
                        </tr>
                    </thead>
                    <tbody>
                        {a.sistema && (
                            <tr className="text-gray-500 dark:text-gray-400">
                                <td className="pr-4">Programado en el sistema</td>
                                {[1, 2, 3, 4].map((t) => <td key={t} className="px-1 text-right">{fmt(a.sistema.programado[t])}</td>)}
                                <td className="pl-3 text-right">{fmt([1, 2, 3, 4].reduce((s, t) => s + a.sistema.programado[t], 0))}</td>
                            </tr>
                        )}
                        {trimestresTxt.map((t) => {
                            const f = a.archivos[t];
                            return (
                                <tr key={`txt${t}`} className="text-gray-500 dark:text-gray-400">
                                    <td className="pr-4">TXT del {ORDINAL[t]}</td>
                                    {[1, 2, 3, 4].map((q) => (
                                        <td key={q} className="px-1 text-right">
                                            {q === t && f ? <span title="programado / alcanzado">{fmt(f.programado)} / {fmt(f.alcanzado)}</span> : ''}
                                        </td>
                                    ))}
                                    <td className="pl-3 text-right text-xs">
                                        {f ? `meta ${fmt(f.meta_modificada)} · acum. ${fmt(f.acumulado)}` : 'no viene'}
                                    </td>
                                </tr>
                            );
                        })}
                        <tr>
                            <td className="pr-4 pt-2 font-medium">Programado</td>
                            {[1, 2, 3, 4].map((t) => (
                                <td key={t} className="px-1 pt-2">
                                    <Casilla valor={captura.programado[t]} onChange={(v) => setProg(t, v)} invalida={!progOk} />
                                </td>
                            ))}
                            <td className={`pl-3 pt-2 text-right font-medium ${progOk ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-600 dark:text-red-400'}`}>
                                {fmt(sumaProg)} / {fmt(a.meta_anual)}
                            </td>
                        </tr>
                        <tr>
                            <td className="pr-4 pt-1 font-medium">Alcanzado</td>
                            {[1, 2, 3, 4].map((t) => (
                                <td key={t} className="px-1 pt-1">
                                    {t <= ultimo
                                        ? <Casilla valor={captura.alcanzado[t]} onChange={(v) => setAlc(t, v)} invalida={!alcOk} />
                                        : <span className="block w-24 text-right text-xs text-gray-400">sin reportar</span>}
                                </td>
                            ))}
                            <td className={`pl-3 pt-1 text-right font-medium ${alcOk ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-600 dark:text-red-400'}`}>
                                {fmt(sumaAlc)} / {fmt(a.acumulado)}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {(problemas.length > 0 || errorServidor) && (
                <div className="mt-3 text-sm text-red-600 dark:text-red-400">
                    {problemas.map((p, i) => <p key={i}>{p}</p>)}
                    {errorServidor && !problemas.length && <p>{errorServidor}</p>}
                </div>
            )}
        </div>
    );
}

function TablaCuadran({ actividades, ultimo }) {
    const [busqueda, setBusqueda] = useState('');
    const q = busqueda.trim().toLowerCase();
    const filtradas = q
        ? actividades.filter((a) => `${a.codigo} ${a.sistema?.nombre ?? a.nombre_txt}`.toLowerCase().includes(q))
        : actividades;

    return (
        <div className="mt-4">
            <input
                type="search"
                placeholder="Buscar por código o nombre"
                value={busqueda}
                onChange={(e) => setBusqueda(e.target.value)}
                className="w-full sm:w-80 rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-900 px-3 py-1.5 text-sm"
            />
            <div className="mt-3 overflow-x-auto max-h-[32rem] overflow-y-auto">
                <table className="min-w-full text-sm">
                    <thead className="sticky top-0 bg-white dark:bg-gray-800 text-xs text-gray-500 dark:text-gray-400">
                        <tr>
                            <th className="text-left py-2 pr-3 font-normal">Actividad</th>
                            <th className="text-right px-2 font-normal">Meta</th>
                            {[1, 2, 3, 4].map((t) => <th key={t} className="text-right px-2 font-normal">Prog. {ORDINAL[t]}</th>)}
                            {Array.from({ length: ultimo }, (_, i) => <th key={i} className="text-right px-2 font-normal">Alc. {ORDINAL[i + 1]}</th>)}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                        {filtradas.map((a) => (
                            <tr key={a.clave}>
                                <td className="py-1.5 pr-3">
                                    <span className="block text-xs font-mono text-gray-500 dark:text-gray-400">{a.codigo}</span>
                                    {a.sistema?.nombre ?? a.nombre_txt}
                                    {a.avisos.map((m, i) => <span key={i} className="block text-xs text-gray-500 dark:text-gray-400">ⓘ {m}</span>)}
                                </td>
                                <td className="text-right px-2">{fmt(a.meta_anual)}</td>
                                {[1, 2, 3, 4].map((t) => <td key={t} className="text-right px-2">{fmt(a.propuesta.programado[t])}</td>)}
                                {Array.from({ length: ultimo }, (_, i) => <td key={i} className="text-right px-2">{fmt(a.propuesta.alcanzado[i + 1])}</td>)}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
