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
    --viz-surface: #ffffff;
}
@media (prefers-color-scheme: dark) {
    .viz-root {
        --viz-mujer: ${SEX_COLORS.mujer.dark};
        --viz-hombre: ${SEX_COLORS.hombre.dark};
        --viz-no_binario: ${SEX_COLORS.no_binario.dark};
        --viz-no_declarado: ${SEX_COLORS.no_declarado.dark};
        --viz-uncaptured: ${UNCAPTURED_COLOR.dark};
        --viz-surface: #1f2937;
    }
}
`;
