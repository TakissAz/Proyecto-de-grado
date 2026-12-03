declare const route: any;

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { Head, router } from '@inertiajs/react';
import { X, Search, History, ArrowLeft, UserRound, CalendarClock, FileDown } from 'lucide-react';
import { Badge } from '@/Components/ui/badge';
import { Boton, BotonLink } from '@/Components/ui/boton';
import AvatarIniciales from '@/Components/ui/avatar-iniciales';
import { useEffect, useState } from 'react';
import clsx from 'clsx';

interface ActivityUser { id: number | null; name: string; email?: string | null; roles?: { nombre: string }[]; }
interface RelatedPerson extends ActivityUser { tipo: 'paciente'; }

interface ActivityRow {
    id: number;
    log_name?: string | null;
    description: string;
    event?: string | null;
    created_at?: string | null;
    created_at_bolivia?: string | null;
    causer?: ActivityUser | null;
    persona_relacionada?: RelatedPerson | null;
    subject_type?: string | null;
    subject_id?: number | null;
    properties?: { attributes?: Record<string, unknown>; old?: Record<string, unknown>; [key:string]: unknown };
    cambios_legibles?: Array<{ campo: string; antes?: string | null; despues?: string | null }>;
}

interface PaginatedActivities {
    data?: ActivityRow[];
    links?: Array<{ url: string | null; label: string; active: boolean }>;
    meta?: { current_page: number; last_page: number; per_page: number; total: number; from: number | null; to: number | null; };
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number | null;
    to?: number | null;
}

interface Filters { buscar: string; paciente: string; responsable: string; }
interface Responsable { id:number; name:string; email?:string|null; roles:string[] }

interface Props extends PageProps {
    actividades: PaginatedActivities;
    filtros: Filters;
    responsables: Responsable[];
    pacienteSeleccionada?: {id_paciente:number;nombre_completo:string;ci:string;email?:string|null;estado:string;created_at?:string|null;updated_at?:string|null}|null;
}

export default function Actividad({ actividades, filtros, responsables, pacienteSeleccionada }: Props) {
    const [buscar, setBuscar] = useState(filtros.buscar ?? '');
    const [paciente, setPaciente] = useState(filtros.paciente ?? '');
    const [responsable, setResponsable] = useState(filtros.responsable ?? '');

    useEffect(() => {
        setBuscar(filtros.buscar ?? '');
        setPaciente(filtros.paciente ?? '');
        setResponsable(filtros.responsable ?? '');
    }, [filtros.buscar, filtros.paciente, filtros.responsable]);

    const applyFilters = (page = 1) => {
        router.get(route('admin.auditoria.actividad'), { buscar, paciente, responsable, page }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const clearFilters = () => {
        setBuscar(''); setPaciente(''); setResponsable('');
        router.get(route('admin.auditoria.actividad'), {}, { preserveState: true, preserveScroll: true, replace: true });
    };

    const filas = actividades?.data ?? [];
    const enlaces = actividades?.links ?? [];
    const pageCount = actividades?.meta?.last_page ?? actividades?.last_page ?? 1;
    const total = actividades?.meta?.total ?? actividades?.total ?? filas.length;

    return (
        <AuthenticatedLayout header={<h2>Actividad de pacientes</h2>}>
            <Head title="Actividad de pacientes" />

            <div className="space-y-5">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-green/12 text-brand-green-dark dark:text-brand-green">
                            <History size={20} strokeWidth={1.8} />
                        </div>
                        <div>
                            <h2 className="text-[18px] font-bold text-ink dark:text-ink-dark">Actividad</h2>
                            <p className="text-[12px] text-ink-muted dark:text-ink-muted-dark">Eventos generados por el módulo de pacientes.</p>
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2"><a href={route('admin.reportes.actividad-pacientes.pdf', { buscar, paciente, responsable })} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1.5 rounded-lg border border-surface-border bg-surface-card px-3 py-2 text-[11px] font-semibold text-ink hover:border-brand-green/40 dark:border-surface-border-dark dark:bg-surface-card-dark dark:text-ink-dark"><FileDown size={14} /> Reporte</a><BotonLink href={route('admin.auditoria.pacientes')} variante="outline" tamano="md"><ArrowLeft size={14} strokeWidth={1.8} /> Volver a pacientes</BotonLink></div>
                </div>

                {pacienteSeleccionada && <section className="card-elevated border-brand-green/20 p-4"><div className="flex flex-wrap items-center gap-4"><div className="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-green/10 text-brand-green"><UserRound size={20}/></div><div className="min-w-0 flex-1"><div className="flex flex-wrap items-center gap-2"><h3 className="text-sm font-bold">Historial de {pacienteSeleccionada.nombre_completo}</h3><span className="rounded-md bg-brand-green/10 px-2 py-1 text-[9px] font-bold capitalize text-brand-green">{pacienteSeleccionada.estado}</span></div><p className="mt-1 text-[10px] text-ink-muted">CI {pacienteSeleccionada.ci} · {pacienteSeleccionada.email||'Sin correo'} · Expediente #{pacienteSeleccionada.id_paciente}</p></div><div className="flex items-start gap-2 rounded-lg border border-surface-border bg-black/[0.015] px-3 py-2 dark:border-surface-border-dark dark:bg-white/[0.02]"><CalendarClock size={14} className="mt-0.5 text-brand-green"/><div className="space-y-0.5"><FechaBolivia valor={pacienteSeleccionada.created_at} etiqueta="Creado" compacta/><FechaBolivia valor={pacienteSeleccionada.updated_at} etiqueta="Último cambio" compacta/><p className="text-[8.5px] font-semibold uppercase tracking-wide text-ink-muted/70">Hora de Bolivia · UTC−4</p></div></div></div></section>}

                {/* Filtros */}
                <form className="card-elevated p-4" onSubmit={(e) => { e.preventDefault(); applyFilters(1); }}>
                    <div className="grid grid-cols-1 gap-3 items-end md:grid-cols-2 xl:grid-cols-[1.5fr_1fr_1.35fr_auto]">
                        <label className="block">
                            <span className="mb-1.5 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted dark:text-ink-muted-dark">Buscar</span>
                            <div className="relative">
                                <Search size={14} strokeWidth={1.8} className="absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted/60 dark:text-ink-muted-dark/60" />
                                <input type="text"
                                    className="w-full rounded-lg border border-surface-border bg-[#FAF9F6] py-2 pl-9 pr-3 text-[12.5px] text-ink outline-none transition-colors placeholder:text-ink-muted/50 focus:border-brand-green/50 dark:border-surface-border-dark dark:bg-[#20232B] dark:text-ink-dark"
                                    placeholder="Evento, descripción o usuario" value={buscar} onChange={(e) => setBuscar(e.target.value)} />
                            </div>
                        </label>
                        <label className="block">
                            <span className="mb-1.5 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted dark:text-ink-muted-dark">Responsable</span>
                            <select
                                className="w-full rounded-lg border border-surface-border bg-[#FAF9F6] px-3 py-2 text-[12px] text-ink outline-none transition-colors focus:border-brand-green/50 dark:border-surface-border-dark dark:bg-[#20232B] dark:text-ink-dark"
                                value={responsable}
                                onChange={(e) => setResponsable(e.target.value)}
                            >
                                <option value="">Todas las personas</option>
                                {responsables.map((persona) => (
                                    <option key={persona.id} value={persona.id}>
                                        {persona.name}{persona.roles.length ? ` · ${persona.roles.join(', ')}` : ''}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="block">
                            <span className="mb-1.5 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted dark:text-ink-muted-dark">Paciente ID</span>
                            <input type="number" min="1"
                                className="w-full rounded-lg border border-surface-border bg-[#FAF9F6] px-3 py-2 text-[12.5px] text-ink outline-none transition-colors focus:border-brand-green/50 dark:border-surface-border-dark dark:bg-[#20232B] dark:text-ink-dark"
                                value={paciente} onChange={(e) => setPaciente(e.target.value)} />
                        </label>
                        <div className="flex gap-2 items-end">
                            <Boton type="submit" tamano="md">Filtrar</Boton>
                            <Boton type="button" variante="ghost" tamano="md" onClick={clearFilters}><X size={14} strokeWidth={1.8} /> Limpiar</Boton>
                        </div>
                    </div>
                </form>

                {/* Tabla */}
                <div className="card-elevated overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left">
                            <thead>
                                <tr className="border-b border-surface-border text-[10px] font-semibold uppercase tracking-wider text-ink-muted dark:border-surface-border-dark dark:text-ink-muted-dark">
                                    <th className="px-4 py-3">Fecha y hora (Bolivia)</th>
                                    <th className="px-4 py-3">Evento</th>
                                    <th className="px-4 py-3">Descripción</th>
                                    <th className="px-4 py-3">Responsable / persona</th>
                                    <th className="px-4 py-3">Paciente afectado</th>
                                    <th className="px-4 py-3">Cambios</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-surface-border dark:divide-surface-border-dark">
                                {filas.length === 0 ? (
                                    <tr><td colSpan={6} className="px-4 py-12 text-center text-[12px] text-ink-muted dark:text-ink-muted-dark">No se encontraron actividades.</td></tr>
                                ) : filas.map((a) => (
                                    <tr key={a.id} className="transition-colors hover:bg-black/[0.015] dark:hover:bg-white/[0.02]">
                                        <td className="px-4 py-3"><FechaBolivia valor={a.created_at_bolivia ?? a.created_at}/></td>
                                        <td className="px-4 py-3"><Badge color="gray">{a.event ?? '—'}</Badge></td>
                                        <td className="px-4 py-3 text-[12px] text-ink dark:text-ink-dark">{a.description}</td>
                                        <td className="px-4 py-3"><PersonaActividad actividad={a}/></td>
                                        <td className="px-4 py-3 text-[11px] text-ink-muted dark:text-ink-muted-dark"><p className="font-semibold text-ink dark:text-ink-dark">{a.persona_relacionada?.name ?? a.subject_type?.split('\\').pop() ?? 'Registro'}</p><p className="mt-0.5 text-[9px]">Paciente · Expediente #{a.subject_id ?? '—'}</p></td>
                                        <td className="max-w-[280px] px-4 py-3"><Cambios cambios={a.cambios_legibles} properties={a.properties}/></td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex flex-col sm:flex-row justify-between items-center gap-2 border-t border-surface-border px-4 py-3 dark:border-surface-border-dark">
                        <p className="text-[11px] text-ink-muted dark:text-ink-muted-dark">Total: {total} eventos</p>
                        {pageCount > 1 ? (
                            <div className="flex flex-wrap gap-1">
                                {enlaces.map((link, i) => {
                                    const label = link.label.replace('&laquo; Previous', '«').replace('Next &raquo;', '»').replace('pagination.previous', '«').replace('pagination.next', '»');
                                    return (
                                        <button key={`${label}-${i}`}
                                            className={clsx('flex h-7 min-w-7 items-center justify-center rounded-lg px-2 text-[11px] font-semibold transition-colors disabled:opacity-40',
                                                link.active ? 'bg-brand-green text-white' : 'text-ink-muted hover:bg-black/[0.04] dark:text-ink-muted-dark dark:hover:bg-white/[0.05]')}
                                            disabled={!link.url} onClick={() => link.url && router.get(link.url, {}, { preserveScroll: true, preserveState: true, replace: true })}
                                            dangerouslySetInnerHTML={{ __html: label }} />
                                    );
                                })}
                            </div>
                        ) : null}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function FechaBolivia({ valor, etiqueta, compacta = false }:{valor?:string|null;etiqueta?:string;compacta?:boolean}) {
    const fecha = formatearFechaBolivia(valor);

    if (!fecha) {
        return <p className="text-[10px] text-ink-muted">{etiqueta ? `${etiqueta}: —` : '—'}</p>;
    }

    if (compacta) {
        return <p className="text-[9.5px] text-ink-muted dark:text-ink-muted-dark"><span className="font-semibold text-ink dark:text-ink-dark">{etiqueta}:</span> {fecha.dia} · {fecha.hora}</p>;
    }

    return <div className="min-w-[132px]">
        <p className="text-[11px] font-semibold capitalize text-ink dark:text-ink-dark">{fecha.dia}</p>
        <div className="mt-0.5 flex items-center gap-1.5">
            <span className="text-[10px] text-ink-muted dark:text-ink-muted-dark">{fecha.hora}</span>
            <span className="rounded bg-brand-green/10 px-1.5 py-0.5 text-[7.5px] font-bold uppercase tracking-wide text-brand-green">BOT</span>
        </div>
    </div>;
}

function PersonaActividad({ actividad }:{actividad:ActivityRow}) {
    const persona = actividad.causer ?? actividad.persona_relacionada;
    const tieneResponsable = Boolean(actividad.causer);

    if (!persona) {
        return <div><p className="text-[11px] font-semibold">Sin persona identificada</p><p className="text-[9px] text-ink-muted">Registro automático sin usuario vinculado</p></div>;
    }

    return <div className="flex min-w-[205px] items-start gap-2.5">
        <AvatarIniciales nombre={persona.name} size={30}/>
        <div className="min-w-0">
            <p className="truncate text-[11.5px] font-semibold text-ink dark:text-ink-dark">{persona.name}</p>
            <p className="truncate text-[9px] text-ink-muted dark:text-ink-muted-dark">{persona.email ?? 'Sin correo registrado'}</p>
            <p className={clsx('mt-1 text-[8px] font-semibold', tieneResponsable ? 'text-brand-green' : 'text-category-others')}>
                {tieneResponsable ? 'Responsable de la acción' : 'Paciente vinculado · autor histórico no registrado'}
            </p>
            <div className="mt-1 flex flex-wrap gap-1">{persona.roles?.map(r=><span key={r.nombre} className="rounded bg-brand-green/10 px-1.5 py-0.5 text-[8px] font-bold capitalize text-brand-green">{r.nombre}</span>)}</div>
        </div>
    </div>;
}

function formatearFechaBolivia(valor?:string|null):{dia:string;hora:string}|null {
    if (!valor) return null;
    const fecha = new Date(valor);
    if (Number.isNaN(fecha.getTime())) return null;

    return {
        dia: new Intl.DateTimeFormat('es-BO', {
            day: '2-digit', month: 'short', year: 'numeric', timeZone: 'America/La_Paz',
        }).format(fecha),
        hora: new Intl.DateTimeFormat('es-BO', {
            hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23', timeZone: 'America/La_Paz',
        }).format(fecha),
    };
}

function Cambios({cambios,properties}:{cambios?:ActivityRow['cambios_legibles'];properties?:ActivityRow['properties']}) {
 if(cambios?.length)return <div className="space-y-1">{cambios.map(({campo,antes,despues})=><p key={campo} className="text-[9px] text-ink-muted"><b className="text-ink dark:text-ink-dark">{campo}:</b> {antes?`${antes} → `:''}{despues??'Sin cambio'}</p>)}</div>;
 const nuevo=properties?.attributes??{}; const anterior=properties?.old??{}; const campos=Array.from(new Set([...Object.keys(anterior),...Object.keys(nuevo)])).filter(k=>!['updated_at','created_at'].includes(k));
 if(!campos.length){const extras=properties?Object.entries(properties).filter(([k])=>!['attributes','old'].includes(k)):[];return extras.length?<div className="space-y-1">{extras.slice(0,4).map(([k,v])=><p key={k} className="text-[9px]"><b>{k.replaceAll('_',' ')}:</b> {formatear(v)}</p>)}</div>:<span className="text-[10px] text-ink-muted">Sin cambios de campos</span>}
 return <div className="space-y-1">{campos.slice(0,5).map(k=><p key={k} className="text-[9px] text-ink-muted"><b className="text-ink dark:text-ink-dark">{k.replaceAll('_',' ')}:</b> {k in anterior?`${formatear(anterior[k])} → `:''}{formatear(nuevo[k])}</p>)}{campos.length>5&&<p className="text-[9px] font-semibold text-brand-green">+{campos.length-5} cambios más</p>}</div>;
}
function formatear(v:unknown):string { if(v===null||v===undefined||v==='')return 'vacío'; if(typeof v==='boolean')return v?'Sí':'No'; if(typeof v==='object')return JSON.stringify(v); return String(v); }
