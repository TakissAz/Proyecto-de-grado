declare const route: any;

import DashboardFiltros from '@/Components/dashboard/DashboardFiltros';
import { DatoMetrica, GraficoTorta, KpiMetrica, PanelMetrica } from '@/Components/metricas/GraficosMetricas';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { Activity, ArrowLeft, ClipboardCheck, HeartPulse, Salad, Users } from 'lucide-react';
import { useState } from 'react';
import AvatarPaciente from '@/Components/ui/avatar-paciente';

type Conteos = Record<string, number>;
type PacienteListado = { id: number | null; nombre: string; ci: string; avatar_url: string | null; detalle: string };
type Props = {
    metricas: {
        resumen: Conteos;
        planes: Conteos;
        seguimiento: Conteos;
        consultas: Conteos;
        citas: Conteos;
    };
    listados: Record<string, Record<string, PacienteListado[]>>;
};

const n = (valor?: number) => Number(valor ?? 0);
const categoriaInterna = (grafica: string, categoria: string) => {
    const texto = categoria.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    if (grafica === 'planes') {
        if (texto.startsWith('activo')) return 'activo';
        if (texto.startsWith('aprobado')) return 'aprobado';
        if (texto.startsWith('en revision')) return 'en_revision';
        if (texto.startsWith('sugerido')) return 'sugerido';
        if (texto.startsWith('finalizado')) return 'finalizado';
        if (texto.startsWith('rechazado')) return 'rechazado';
    }
    if (grafica === 'seguimiento') {
        if (texto.startsWith('completada')) return 'completada';
        if (texto.startsWith('parcial')) return 'parcial';
        if (texto.startsWith('reemplazada')) return 'reemplazada';
        if (texto.startsWith('no realizada')) return 'no_realizada';
        if (texto.startsWith('pendiente')) return 'pendiente';
    }
    if (grafica === 'citas') return texto.startsWith('pendiente') ? 'pendiente' : texto.startsWith('atendida') ? 'atendida' : 'cancelada';
    if (grafica === 'puntualidad') return texto.includes('tard') ? 'tardio' : 'oportuno';
    if (grafica === 'consultas') return texto.startsWith('cerrada') ? 'cerrada' : texto.startsWith('anulada') ? 'anulada' : 'abierta';
    return categoria;
};

export default function Metricas({ metricas: m, listados }: Props) {
    const [seleccion, setSeleccion] = useState<{ grafica: string; categoria: string; titulo: string } | null>(null);
    const seleccionar = (grafica: string, categoria: string, titulo: string) => {
        if (!categoria) {
            setSeleccion(null);
            return;
        }
        const categoriaNormalizada = categoriaInterna(grafica, categoria);
        setSeleccion(actual => actual?.grafica === grafica && actual.categoria === categoriaNormalizada ? null : { grafica, categoria: categoriaNormalizada, titulo });
    };
    const pacientesSeleccionados = seleccion ? (listados[seleccion.grafica]?.[seleccion.categoria] ?? []) : [];
    return (
        <AuthenticatedLayout title="Métricas nutricionales">
            <Head title="Métricas nutricionales" />

            <main className="w-full max-w-none space-y-5">
                <header className="relative overflow-hidden rounded-2xl border border-surface-border bg-surface-card p-6 dark:border-surface-border-dark dark:bg-[#1c2027]">
                    <div className="absolute inset-y-0 left-0 w-1 bg-brand-green" />
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div className="flex items-center gap-4">
                            <div className="hidden h-12 w-12 items-center justify-center rounded-2xl bg-brand-green/10 text-brand-green-dark sm:flex dark:text-brand-green"><Activity size={23} /></div>
                            <div>
                                <p className="text-[9.5px] font-bold uppercase tracking-[.18em] text-brand-green-dark dark:text-brand-green">Análisis nutricional</p>
                                <h1 className="mt-1 text-2xl font-bold tracking-tight">Métricas nutricionales</h1>
                                <p className="mt-1 text-[12px] text-ink-muted">Planes, adherencia y seguimiento de los pacientes a tu cargo.</p>
                            </div>
                        </div>
                        <Link href={route('nutricionista.dashboard')} className="inline-flex items-center gap-2 rounded-xl border border-surface-border px-4 py-2.5 text-[11px] font-bold text-ink-muted dark:border-surface-border-dark"><ArrowLeft size={14} /> Volver al dashboard</Link>
                    </div>
                </header>

                {false && <DashboardFiltros
                    routeName="nutricionista.metricas"
                    filtros={{}}
                    segmentoClave="estado_plan"
                    segmentoEtiqueta="Estado del plan"
                    opciones={[
                        { valor: 'sugerido', etiqueta: 'Sugerido' }, { valor: 'en_revision', etiqueta: 'En revisión' },
                        { valor: 'aprobado', etiqueta: 'Aprobado' }, { valor: 'activo', etiqueta: 'Activo' },
                        { valor: 'finalizado', etiqueta: 'Finalizado' }, { valor: 'rechazado', etiqueta: 'Rechazado' },
                    ]}
                />}

                <section className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <KpiMetrica icon={Users} titulo="Pacientes incluidos" valor={n(m.resumen.pacientes)} detalle="Con consulta o plan en el periodo" tono="green" />
                    <KpiMetrica icon={Salad} titulo="Planes activos" valor={n(m.resumen.planes_activos)} detalle="Aprobados o actualmente activos" tono="orange" />
                    <KpiMetrica icon={HeartPulse} titulo="Adherencia promedio" valor={`${n(m.resumen.adherencia)}%`} detalle="Según registros de comidas" tono="green" />
                    <KpiMetrica icon={ClipboardCheck} titulo="Consultas" valor={n(m.resumen.consultas)} detalle="Atenciones nutricionales registradas" tono="blue" />
                </section>

                <section className="grid gap-5 xl:grid-cols-3">
                    <GraficoTorta titulo="Estado de los planes" subtitulo="Planificación nutricional del periodo" segmentos={[
                        { etiqueta: 'Activos', valor: n(m.planes.activos), color: '#22c55e', filtro: 'activo' }, { etiqueta: 'Aprobados', valor: n(m.planes.aprobados), color: '#38bdf8', filtro: 'aprobado' },
                        { etiqueta: 'En revisión', valor: n(m.planes.revision), color: '#f59e0b', filtro: 'en_revision' }, { etiqueta: 'Sugeridos', valor: n(m.planes.sugeridos), color: '#a855f7', filtro: 'sugerido' },
                        { etiqueta: 'Finalizados', valor: n(m.planes.finalizados), color: '#94a3b8', filtro: 'finalizado' }, { etiqueta: 'Rechazados', valor: n(m.planes.rechazados), color: '#ef4444', filtro: 'rechazado' },
                    ]} filtrable filtroValor={seleccion?.grafica === 'planes' ? seleccion.categoria : ''} onFiltroChange={categoria => seleccionar('planes', categoria, 'Estado de plan: ' + categoria.replace('_', ' '))} />
                    <GraficoTorta titulo="Cumplimiento de comidas" subtitulo="Registros de los pacientes" segmentos={[
                        { etiqueta: 'Completadas', valor: n(m.seguimiento.completada), color: '#22c55e', filtro: 'completada' }, { etiqueta: 'Parciales', valor: n(m.seguimiento.parcial), color: '#f59e0b', filtro: 'parcial' },
                        { etiqueta: 'Reemplazadas', valor: n(m.seguimiento.reemplazada), color: '#38bdf8', filtro: 'reemplazada' }, { etiqueta: 'No realizadas', valor: n(m.seguimiento.no_realizada), color: '#ef4444', filtro: 'no_realizada' },
                        { etiqueta: 'Pendientes', valor: n(m.seguimiento.pendiente), color: '#94a3b8', filtro: 'pendiente' },
                    ]} filtrable filtroValor={seleccion?.grafica === 'seguimiento' ? seleccion.categoria : ''} onFiltroChange={categoria => seleccionar('seguimiento', categoria, 'Comidas: ' + categoria.replace('_', ' '))} />
                    <GraficoTorta titulo="Estado de las citas" subtitulo="Agenda nutricional del periodo" segmentos={[
                        { etiqueta: 'Pendientes', valor: n(m.citas.pendientes), color: '#38bdf8', filtro: 'pendiente' }, { etiqueta: 'Atendidas', valor: n(m.citas.atendidas), color: '#22c55e', filtro: 'atendida' },
                        { etiqueta: 'Canceladas o reprogramadas', valor: n(m.citas.canceladas), color: '#f59e0b', filtro: 'cancelada' },
                    ]} filtrable filtroValor={seleccion?.grafica === 'citas' ? seleccion.categoria : ''} onFiltroChange={categoria => seleccionar('citas', categoria, 'Citas: ' + categoria.replace('_', ' '))} />
                </section>

                <section className="grid gap-5 xl:grid-cols-2">
                    <GraficoTorta titulo="Puntualidad de registros" subtitulo="Hora de envío de las comidas registradas" segmentos={[
                        { etiqueta: 'Registrados a tiempo', valor: n(m.seguimiento.oportuno), color: '#22c55e', filtro: 'oportuno' },
                        { etiqueta: 'Registros tardíos', valor: n(m.seguimiento.tardio), color: '#f59e0b', filtro: 'tardio' },
                    ]} filtrable filtroValor={seleccion?.grafica === 'puntualidad' ? seleccion.categoria : ''} onFiltroChange={categoria => seleccionar('puntualidad', categoria, 'Puntualidad: ' + categoria.replace('_', ' '))} />
                    <GraficoTorta titulo="Estado de consultas" subtitulo="Atenciones nutricionales del periodo" segmentos={[
                        { etiqueta: 'Abiertas', valor: n(m.consultas.abiertas), color: '#38bdf8', filtro: 'abierta' },
                        { etiqueta: 'Cerradas', valor: n(m.consultas.cerradas), color: '#22c55e', filtro: 'cerrada' },
                        { etiqueta: 'Anuladas', valor: n(m.consultas.anuladas), color: '#94a3b8', filtro: 'anulada' },
                    ]} filtrable filtroValor={seleccion?.grafica === 'consultas' ? seleccion.categoria : ''} onFiltroChange={categoria => seleccionar('consultas', categoria, 'Consultas: ' + categoria.replace('_', ' '))} />
                </section>

                {seleccion && <ListadoPacientesMetrica titulo={seleccion.titulo} pacientes={pacientesSeleccionados} cerrar={() => setSeleccion(null)} />}

                <PanelMetrica icon={Activity} titulo="Prioridades de seguimiento" subtitulo="Indicadores que requieren revisión profesional" tono="orange">
                    <div className="grid gap-3 sm:grid-cols-3">
                        <DatoMetrica titulo="Registros por revisar" valor={n(m.seguimiento.por_revisar)} detalle="Comidas registradas aún sin revisión" alerta />
                        <DatoMetrica titulo="Comidas pendientes" valor={n(m.seguimiento.pendiente)} detalle="Planificadas sin retroalimentación" alerta={n(m.seguimiento.pendiente) > 0} />
                        <DatoMetrica titulo="Citas de hoy" valor={n(m.citas.hoy)} detalle="Agenda nutricional del día" />
                    </div>
                </PanelMetrica>
            </main>
        </AuthenticatedLayout>
    );
}

function ListadoPacientesMetrica({ titulo, pacientes, cerrar }: { titulo: string; pacientes: PacienteListado[]; cerrar: () => void }) {
    const [pagina, setPagina] = useState(1);
    const porPagina = 8;
    const ultimaPagina = Math.max(1, Math.ceil(pacientes.length / porPagina));
    const paginaActual = Math.min(pagina, ultimaPagina);
    const visibles = pacientes.slice((paginaActual - 1) * porPagina, paginaActual * porPagina);

    return <section className="overflow-hidden rounded-2xl border border-brand-green/20 bg-surface-card dark:border-brand-green/20 dark:bg-surface-card-dark">
        <header className="flex flex-wrap items-center justify-between gap-3 border-b border-surface-border bg-brand-green/[.035] px-5 py-4 dark:border-surface-border-dark">
            <div><p className="text-[9px] font-bold uppercase tracking-wider text-brand-green-dark dark:text-brand-green">Listado según la gráfica</p><h2 className="mt-1 text-[14px] font-bold text-ink dark:text-ink-dark">{titulo}</h2><p className="mt-0.5 text-[10px] text-ink-muted dark:text-ink-muted-dark">{pacientes.length} paciente(s) relacionados con la categoría seleccionada.</p></div>
            <button type="button" onClick={cerrar} className="rounded-lg border border-surface-border px-3 py-2 text-[10px] font-bold text-ink-muted hover:text-brand-green-dark dark:border-surface-border-dark dark:hover:text-brand-green">Quitar filtro</button>
        </header>
        {!visibles.length ? <div className="px-5 py-10 text-center text-[11px] text-ink-muted">No hay pacientes asociados a esta categoría.</div> : <><div className="divide-y divide-surface-border dark:divide-surface-border-dark">{visibles.map((paciente, indice) => <div key={(paciente.id ?? 'sin-id') + '-' + indice} className="flex flex-wrap items-center justify-between gap-3 px-5 py-3"><div className="flex min-w-0 items-center gap-3"><AvatarPaciente nombre={paciente.nombre} avatarUrl={paciente.avatar_url} size="sm" /><div className="min-w-0"><p className="truncate text-[11px] font-bold text-ink dark:text-ink-dark">{paciente.nombre}</p><p className="text-[9.5px] text-ink-muted dark:text-ink-muted-dark">CI: {paciente.ci}</p></div></div><p className="max-w-md text-right text-[10px] text-ink-muted dark:text-ink-muted-dark">{paciente.detalle}</p></div>)}</div>{ultimaPagina > 1 && <footer className="flex items-center justify-between border-t border-surface-border px-5 py-3 text-[9.5px] dark:border-surface-border-dark"><span className="text-ink-muted">Mostrando {(paginaActual - 1) * porPagina + 1}–{Math.min(paginaActual * porPagina, pacientes.length)} de {pacientes.length}</span><div className="flex gap-2"><button type="button" disabled={paginaActual === 1} onClick={() => setPagina(paginaActual - 1)} className="rounded-lg border border-surface-border px-2.5 py-1 font-bold disabled:opacity-35 dark:border-surface-border-dark">Anterior</button><button type="button" disabled={paginaActual === ultimaPagina} onClick={() => setPagina(paginaActual + 1)} className="rounded-lg border border-surface-border px-2.5 py-1 font-bold disabled:opacity-35 dark:border-surface-border-dark">Siguiente</button></div></footer>}</>}
    </section>;
}
