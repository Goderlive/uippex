import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';

/**
 * Selector de sexo autodeclarado.
 *
 * El dato es opcional a propósito: se usa para reportar cifras desagregadas y
 * dejarlo vacío es una respuesta válida distinta de "prefiero no declararlo".
 */
export default function SexSelect({
    value,
    options = [],
    onChange,
    error,
    id = 'sex',
    label = 'Sexo (autodeclarado, opcional)',
    hint = 'Se utiliza únicamente para reportar cifras desagregadas por sexo.',
    className = '',
}) {
    return (
        <div className={className}>
            <InputLabel htmlFor={id} value={label} />
            <select
                id={id}
                name={id}
                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:focus:border-indigo-600 dark:focus:ring-indigo-600"
                value={value ?? ''}
                onChange={(e) => onChange(e.target.value)}
            >
                <option value="">-- Sin especificar --</option>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
            {hint && (
                <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">{hint}</p>
            )}
            <InputError message={error} className="mt-2" />
        </div>
    );
}
