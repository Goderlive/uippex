/**
 * Paleta categórica para los reportes de composición.
 *
 * Los cuatro tonos son las primeras cuatro ranuras categóricas en su orden
 * documentado: ese orden es el mecanismo de seguridad para daltonismo, no una
 * decisión estética, y validó las seis comprobaciones en modo claro y oscuro
 * contra las superficies reales de la app (#ffffff y gray-800).
 *
 * "Sin capturar" no recibe una ranura categórica a propósito: es ausencia de
 * dato, no una categoría más, y va en gris neutro.
 */
export const SEX_COLORS = {
    mujer: { light: '#2a78d6', dark: '#3987e5' },
    hombre: { light: '#eb6834', dark: '#d95926' },
    no_binario: { light: '#1baf7a', dark: '#199e70' },
    no_declarado: { light: '#eda100', dark: '#c98500' },
};

export const UNCAPTURED_COLOR = { light: '#c3c2b7', dark: '#383835' };

export const SEX_ORDER = ['mujer', 'hombre', 'no_binario', 'no_declarado'];

/**
 * Series del tablero: ranuras categóricas 1 y 2 (azul y naranja).
 */
export const SERIES = {
    programmed: { light: '#2a78d6', dark: '#3987e5' },
    executed: { light: '#eb6834', dark: '#d95926' },
};

/**
 * Paleta de estatus. Es fija y deliberadamente distinta de las ranuras
 * categóricas para que un color de estatus nunca se confunda con una serie.
 * Nunca carga el significado sola: siempre va acompañada de su etiqueta.
 */
export const STATUS = {
    rebasada: { color: '#0ca30c', label: 'Meta rebasada' },
    optimo: { color: '#0ca30c', label: 'Óptimo' },
    aceptable: { color: '#fab219', label: 'Aceptable' },
    rezago: { color: '#ec835a', label: 'Con rezago' },
    critico: { color: '#d03b3b', label: 'Crítico' },
    sin_meta: { color: '#898781', label: 'Sin meta' },
};

/**
 * Bloque de estilos que expone la paleta como custom properties. Tailwind está
 * en modo `media`, así que el bloque oscuro usa la misma señal que el resto de
 * la interfaz.
 */
export const VIZ_STYLE = `
.viz-root {
    --viz-mujer: ${SEX_COLORS.mujer.light};
    --viz-hombre: ${SEX_COLORS.hombre.light};
    --viz-no_binario: ${SEX_COLORS.no_binario.light};
    --viz-no_declarado: ${SEX_COLORS.no_declarado.light};
    --viz-uncaptured: ${UNCAPTURED_COLOR.light};
    --viz-programmed: ${SERIES.programmed.light};
    --viz-executed: ${SERIES.executed.light};
    --viz-grid: #e1e0d9;
    --viz-axis: #c3c2b7;
    --viz-surface: #ffffff;
}
@media (prefers-color-scheme: dark) {
    .viz-root {
        --viz-mujer: ${SEX_COLORS.mujer.dark};
        --viz-hombre: ${SEX_COLORS.hombre.dark};
        --viz-no_binario: ${SEX_COLORS.no_binario.dark};
        --viz-no_declarado: ${SEX_COLORS.no_declarado.dark};
        --viz-uncaptured: ${UNCAPTURED_COLOR.dark};
        --viz-programmed: ${SERIES.programmed.dark};
        --viz-executed: ${SERIES.executed.dark};
        --viz-grid: #2c2c2a;
        --viz-axis: #383835;
        --viz-surface: #1f2937;
    }
}
`;
