/**
 * Opciones para operaciones que actualizan la pantalla actual.
 * Mantienen el componente y el desplazamiento, evitan entradas innecesarias
 * en el historial y ocultan la barra global de navegación.
 */
export const visitaSuave = {
    preserveScroll: true,
    preserveState: true,
    replace: true,
    showProgress: false,
} as const;
