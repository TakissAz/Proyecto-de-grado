declare const route: any;

import Modal from '@/Components/ui/modal';
import { useForm } from '@inertiajs/react';
import { Save, UserPlus } from 'lucide-react';
import CampoUsuario from './CampoUsuario';
import type { RoleOption } from './types';

interface Props { roles: RoleOption[]; onCerrar: () => void; }

const selectClass = 'w-full rounded-lg border border-surface-border bg-[#FAF9F6] px-3 py-2 text-[12.5px] capitalize text-ink outline-none transition-colors focus:border-brand-green/50 focus:ring-0 dark:border-surface-border-dark dark:bg-[#20232B] dark:text-ink-dark';

export default function CrearUsuarioModal({ roles, onCerrar }: Props) {
    const { data, setData, post, processing, errors, reset } = useForm({ name: '', email: '', password: '', estado: 'activo', id_rol: '' });
    const guardar = () => post(route('admin.users.store'), {
        preserveScroll: true,
        onSuccess: () => { reset(); onCerrar(); },
    });

    return <Modal abierto titulo="Nuevo usuario" subtitulo="Crea una cuenta y asigna su rol activo sin salir del directorio." onCerrar={processing ? () => undefined : onCerrar}>
        <div className="mb-5 flex items-center gap-3 rounded-xl bg-brand-green-soft/50 p-3 dark:bg-brand-green-dark/10"><span className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-green/15 text-brand-green-dark dark:text-brand-green"><UserPlus size={19} /></span><div><p className="text-[13px] font-semibold text-ink dark:text-ink-dark">Datos de la cuenta</p><p className="text-[10.5px] text-ink-muted dark:text-ink-muted-dark">El usuario se creará en estado activo.</p></div></div>
        <form autoComplete="off" onSubmit={(event) => { event.preventDefault(); guardar(); }} className="space-y-4">
            <input type="text" name="fakeusernameremembered" className="hidden" tabIndex={-1} autoComplete="off" />
            <input type="password" name="fakepasswordremembered" className="hidden" tabIndex={-1} autoComplete="off" />
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2"><CampoUsuario label="Nombre completo" value={data.name} onChange={(valor) => setData('name', valor)} error={errors.name} required autoComplete="off" /><CampoUsuario label="Correo electrónico" type="email" value={data.email} onChange={(valor) => setData('email', valor)} error={errors.email} required autoComplete="off" /></div>
            <CampoUsuario label="Contraseña" type="password" value={data.password} onChange={(valor) => setData('password', valor)} error={errors.password} required autoComplete="new-password" />
            <label className="block"><span className="mb-1.5 block text-[11px] font-semibold text-ink-muted dark:text-ink-muted-dark">Rol activo *</span><select value={data.id_rol} onChange={(event) => setData('id_rol', event.target.value)} className={selectClass}><option value="">Selecciona un rol</option>{roles.map((rol) => <option key={rol.id_rol} value={String(rol.id_rol)}>{rol.nombre}</option>)}</select>{errors.id_rol && <span className="mt-1 block text-[10.5px] text-category-fruits">{errors.id_rol}</span>}</label>
            <div className="flex justify-end gap-2 border-t border-surface-border pt-4 dark:border-surface-border-dark"><button type="button" onClick={onCerrar} disabled={processing} className="rounded-lg px-3 py-2 text-[11.5px] font-semibold text-ink-muted hover:bg-black/[0.03] dark:text-ink-muted-dark dark:hover:bg-white/[0.04]">Cancelar</button><button type="submit" disabled={processing} className="inline-flex items-center gap-1.5 rounded-lg bg-brand-green px-4 py-2 text-[11.5px] font-semibold text-white hover:bg-brand-green-dark disabled:opacity-50"><Save size={13} /> {processing ? 'Guardando...' : 'Crear usuario'}</button></div>
        </form>
    </Modal>;
}
