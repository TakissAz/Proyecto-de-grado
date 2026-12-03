declare const route: any;
import { router } from '@inertiajs/react';
import { Ban, CheckCircle2, LockKeyhole, Pencil } from 'lucide-react';
import { useState } from 'react';
import type { EstadoUsuario } from './types';
const base = 'flex h-7 w-7 items-center justify-center rounded-lg transition-colors disabled:cursor-not-allowed disabled:opacity-25';
interface Props { id: number; nombre: string; estado: EstadoUsuario; onEditar: () => void; }

export default function UsuarioAcciones({ id, nombre, estado, onEditar }: Props) {
    const [procesando, setProcesando] = useState(false);

    const cambiar = (accion: 'activar' | 'inactivar' | 'bloquear') => {
        setProcesando(true);
        router.patch(route(`admin.users.${accion}`, id), {}, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
            showProgress: false,
            onFinish: () => setProcesando(false),
        });
    };

    return <div className="flex items-center justify-end gap-0.5"><button type="button" disabled={procesando} onClick={onEditar} title={`Editar a ${nombre}`} aria-label={`Editar a ${nombre}`} className={`${base} text-ink-muted hover:bg-brand-orange/10 hover:text-brand-orange dark:text-ink-muted-dark`}><Pencil size={13} /></button><button type="button" disabled={procesando || estado === 'activo'} onClick={() => cambiar('activar')} title={`Activar a ${nombre}`} aria-label={`Activar a ${nombre}`} className={`${base} text-ink-muted hover:bg-brand-green-soft hover:text-brand-green-dark dark:text-ink-muted-dark dark:hover:bg-brand-green-dark/20 dark:hover:text-brand-green`}><CheckCircle2 size={13} /></button><button type="button" disabled={procesando || estado === 'inactivo'} onClick={() => cambiar('inactivar')} title={`Inactivar a ${nombre}`} aria-label={`Inactivar a ${nombre}`} className={`${base} text-ink-muted hover:bg-brand-orange/10 hover:text-brand-orange dark:text-ink-muted-dark`}><Ban size={13} /></button><button type="button" disabled={procesando || estado === 'bloqueado'} onClick={() => cambiar('bloquear')} title={`Bloquear a ${nombre}`} aria-label={`Bloquear a ${nombre}`} className={`${base} text-ink-muted hover:bg-category-fruits/10 hover:text-category-fruits dark:text-ink-muted-dark dark:hover:text-[#FF7468]`}><LockKeyhole size={13} /></button></div>;
}

