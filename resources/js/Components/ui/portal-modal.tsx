import type { PropsWithChildren } from 'react';
import { createPortal } from 'react-dom';

/**
 * Renderiza diálogos fuera de la jerarquía visual de tarjetas, paneles y acordeones.
 * Así un modal nunca queda oculto por un contexto local de z-index.
 */
export default function PortalModal({ children }: PropsWithChildren) {
    if (typeof document === 'undefined') return null;

    return createPortal(children, document.body);
}
