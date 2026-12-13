import { Activity, ArrowDown, ArrowRight, ArrowUp, CalendarDays, MessageSquareText, Ruler, Scale, Target } from 'lucide-react';
import clsx from 'clsx';

interface Progreso {
    evaluacion: { fecha_ultima_evaluacion: string | null; peso_inicial: number | null; peso_actual: number | null; cambio_peso: number | null; imc_actual: number | null; clasificacion_imc: string | null; cambio_imc: number | null; cintura_inicial: number | null; cintura_actual: number | null; cambio_cintura: number | null };
    objetivo: { objetivo_principal: string | null; calorias_objetivo: number | null; proteinas_objetivo: number | null; carbohidratos_objetivo: number | null; grasas_objetivo: number | null; fibra_objetivo: number | null };
    adherencia: { comidas_totales: number; completadas: number; parciales: number; no_realizadas: number; reemplazadas: number; pendientes: number; porcentaje_adherencia: number };
    mensaje: string;
}

export type { Progreso };
export interface RegistroProgresoPaciente { id: number; fecha: string | null; peso: number | null; imc: number | null; cintura: number | null; cadera: number | null; porcentaje_grasa: number | null; masa_muscular: number | null; nivel_actividad?: string | null; observaciones?: string | null }

const n = (valor: number | null, unidad = '') => valor === null ? 'Sin registro' : `${valor.toLocaleString('es-BO', { maximumFractionDigits: 2 })}${unidad}`;
const fecha = (valor: string | null) => valor ? new Date(`${valor}T12:00:00`).toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' }) : 'Sin fecha';
const cambio = (actual: number | null, anterior: number | null, unidad = '') => actual === null || anterior === null ? '—' : `${actual - anterior > 0 ? '+' : ''}${n(actual - anterior, unidad)}`;

export default function ProgresoPacienteCard({ progreso, historial = [] }: { progreso: Progreso | null; historial?: RegistroProgresoPaciente[] }) {
    if (!progreso) return null;
    const evaluacion = progreso.evaluacion;
    const adherencia = progreso.adherencia;
    const objetivo = progreso.objetivo;

    return <section className="overflow-hidden rounded-2xl border border-surface-border bg-surface-card p-5 shadow-sm dark:border-surface-border-dark dark:bg-surface-card-dark">
        <div className="flex items-start gap-3 border-b border-surface-border pb-4 dark:border-surface-border-dark">
            <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-patient/15 text-brand-patient dark:text-brand-patient-light"><Activity size={18} strokeWidth={1.8} /></div>
            <div><p className="text-[9px] font-bold uppercase tracking-[0.14em] text-brand-patient dark:text-brand-patient-light">Tu evolución</p><h2 className="mt-0.5 text-[15px] font-bold text-ink dark:text-ink-dark">Mi progreso</h2><p className="text-[11px] text-ink-muted dark:text-ink-muted-dark">{progreso.mensaje}</p></div>
        </div>

        <div className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <Metrica icon={<Scale size={16} />} titulo="Peso" valor={n(evaluacion.peso_actual, ' kg')} detalle={`Inicial: ${n(evaluacion.peso_inicial, ' kg')}`} cambio={evaluacion.cambio_peso} unidad=" kg" tono="green" />
            <Metrica icon={<Activity size={16} />} titulo="IMC" valor={n(evaluacion.imc_actual)} detalle={evaluacion.clasificacion_imc ?? 'Sin clasificación'} cambio={evaluacion.cambio_imc} tono="patient" />
            <Metrica icon={<Ruler size={16} />} titulo="Cintura" valor={n(evaluacion.cintura_actual, ' cm')} detalle={`Inicial: ${n(evaluacion.cintura_inicial, ' cm')}`} cambio={evaluacion.cambio_cintura} unidad=" cm" tono="orange" />
            <Metrica icon={<Activity size={16} />} titulo="Adherencia" valor={n(adherencia.porcentaje_adherencia, '%')} detalle={`${adherencia.completadas} completas · ${adherencia.pendientes} pendientes`} porcentaje={adherencia.porcentaje_adherencia} tono="patient" />
            <Metrica icon={<Target size={16} />} titulo="Objetivo" valor={(objetivo.objetivo_principal ?? 'Por definir').replaceAll('_', ' ')} detalle={n(objetivo.calorias_objetivo, ' kcal/día')} tono="red" texto />
        </div>

        <div className="mt-4 grid gap-3 lg:grid-cols-[1.2fr_.8fr]">
            <Comparativa evaluacion={evaluacion} />
            <Constancia adherencia={adherencia} objetivo={objetivo} />
        </div>

        {historial.length > 0 && <HistorialCambios historial={historial} />}
        {evaluacion.fecha_ultima_evaluacion && <p className="mt-3 text-[10px] text-ink-muted/60 dark:text-ink-muted-dark/60">Última medición registrada: {fecha(evaluacion.fecha_ultima_evaluacion)}</p>}
    </section>;
}

function HistorialCambios({ historial }: { historial: RegistroProgresoPaciente[] }) {
    return <section className="mt-4 overflow-hidden rounded-2xl border border-surface-border dark:border-surface-border-dark">
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-surface-border bg-black/[.012] px-4 py-3 dark:border-surface-border-dark dark:bg-white/[.018]">
            <div><p className="text-[9px] font-bold uppercase tracking-[.14em] text-brand-patient dark:text-brand-patient-light">Tu recorrido</p><h3 className="mt-0.5 text-[13px] font-bold text-ink dark:text-ink-dark">Historial de cambios</h3><p className="mt-0.5 text-[10px] text-ink-muted dark:text-ink-muted-dark">Cada control conserva medidas, cambios y la observación de nutrición.</p></div>
            <span className="rounded-full bg-brand-patient/10 px-2.5 py-1 text-[9px] font-bold text-brand-patient dark:text-brand-patient-light">{historial.length} control{historial.length === 1 ? '' : 'es'}</span>
        </div>
        <div className="overflow-x-auto"><div className="flex min-w-max gap-3 p-4">
            {historial.map((registro, indice) => {
                const previo = historial[indice - 1];
                const esActual = indice === historial.length - 1;
                const actividad = registro.nivel_actividad?.replaceAll('_', ' ');
                return <article key={registro.id} className={clsx('w-72 rounded-xl border p-3.5', esActual ? 'border-brand-green/30 bg-brand-green/[.055] dark:bg-brand-green/[.08]' : 'border-surface-border bg-surface-card dark:border-surface-border-dark dark:bg-surface-card-dark')}>
                    <div className="flex items-start justify-between gap-3"><p className="flex items-center gap-1.5 text-[10px] font-bold text-ink dark:text-ink-dark"><CalendarDays size={12} className="text-brand-patient dark:text-brand-patient-light" />{fecha(registro.fecha)}</p><span className={clsx('mt-1 h-2.5 w-2.5 shrink-0 rounded-full', esActual ? 'bg-brand-green ring-4 ring-brand-green/15' : 'bg-brand-patient')} /></div>
                    <div className="mt-3 grid grid-cols-3 gap-2"><Dato etiqueta="Peso" valor={n(registro.peso, ' kg')} /><Dato etiqueta="IMC" valor={n(registro.imc)} /><Dato etiqueta="Cintura" valor={n(registro.cintura, ' cm')} /></div>
                    {previo ? <div className="mt-3 rounded-lg border border-surface-border/70 bg-black/[.012] px-2.5 py-2 dark:border-surface-border-dark dark:bg-black/10"><p className="text-[8.5px] font-bold uppercase tracking-wide text-ink-muted dark:text-ink-muted-dark">Cambio desde el control anterior</p><div className="mt-1.5 grid grid-cols-3 gap-1.5"><Cambio etiqueta="Peso" valor={cambio(registro.peso, previo.peso, ' kg')} /><Cambio etiqueta="IMC" valor={cambio(registro.imc, previo.imc)} /><Cambio etiqueta="Cintura" valor={cambio(registro.cintura, previo.cintura, ' cm')} /></div></div> : <p className="mt-3 rounded-lg bg-black/[.025] px-2.5 py-2 text-[9px] font-semibold text-ink-muted dark:bg-white/[.04] dark:text-ink-muted-dark">Punto de partida para tus siguientes controles.</p>}
                    {(registro.porcentaje_grasa !== null || registro.masa_muscular !== null) && <div className="mt-2 flex flex-wrap gap-1.5 text-[8.5px] font-semibold"><span className="rounded-md bg-brand-patient/10 px-2 py-1 text-brand-patient dark:text-brand-patient-light">Grasa: {n(registro.porcentaje_grasa, '%')}</span><span className="rounded-md bg-black/[.04] px-2 py-1 text-ink-muted dark:bg-white/[.06] dark:text-ink-muted-dark">Músculo: {n(registro.masa_muscular, ' kg')}</span></div>}
                    {(actividad || registro.observaciones) && <div className="mt-2.5 border-t border-surface-border/70 pt-2.5 dark:border-surface-border-dark">{actividad && <span className="rounded-md bg-info/10 px-1.5 py-0.5 text-[8.5px] font-semibold capitalize text-info">Actividad: {actividad}</span>}{registro.observaciones && <p className="mt-2 flex gap-1.5 text-[9px] leading-relaxed text-ink-muted dark:text-ink-muted-dark"><MessageSquareText size={11} className="mt-0.5 shrink-0 text-brand-patient dark:text-brand-patient-light" />{registro.observaciones}</p>}</div>}
                    {esActual && <p className="mt-3 rounded-lg bg-brand-green/12 px-2 py-1 text-center text-[8.5px] font-bold text-brand-green-dark dark:text-brand-green">Medición actual</p>}
                </article>;
            })}
        </div></div>
    </section>;
}

function Dato({ etiqueta, valor }: { etiqueta: string; valor: string }) { return <div><p className="text-[8px] font-semibold uppercase tracking-wide text-ink-muted dark:text-ink-muted-dark">{etiqueta}</p><p className="mt-1 text-[12px] font-bold text-ink dark:text-ink-dark">{valor}</p></div>; }
function Cambio({ etiqueta, valor }: { etiqueta: string; valor: string }) { return <div><p className="text-[8px] text-ink-muted dark:text-ink-muted-dark">{etiqueta}</p><p className="mt-0.5 text-[9px] font-bold text-ink dark:text-ink-dark">{valor}</p></div>; }

function Comparativa({ evaluacion }: { evaluacion: Progreso['evaluacion'] }) {
    const datos = [{ etiqueta: 'Peso', inicial: evaluacion.peso_inicial, actual: evaluacion.peso_actual, unidad: 'kg', color: 'bg-brand-green' }, { etiqueta: 'Cintura', inicial: evaluacion.cintura_inicial, actual: evaluacion.cintura_actual, unidad: 'cm', color: 'bg-brand-orange' }].filter(d => d.inicial !== null && d.actual !== null) as { etiqueta: string; inicial: number; actual: number; unidad: string; color: string }[];
    return <section className="rounded-2xl border border-surface-border bg-black/[.012] p-4 dark:border-surface-border-dark dark:bg-white/[.018]"><p className="text-[9px] font-bold uppercase tracking-[.14em] text-brand-patient dark:text-brand-patient-light">Cambio visible</p><h3 className="mt-0.5 text-[13px] font-bold text-ink dark:text-ink-dark">Desde tu primer control</h3><p className="mt-0.5 text-[10px] text-ink-muted dark:text-ink-muted-dark">Comparamos la primera medición con la más reciente.</p>{datos.length ? <div className="mt-4 space-y-3">{datos.map(d => <BarraComparativa key={d.etiqueta} {...d} />)}</div> : <p className="mt-4 rounded-xl bg-surface-card px-3 py-4 text-center text-[10.5px] text-ink-muted dark:bg-surface-card-dark dark:text-ink-muted-dark">Aún faltan dos mediciones para comparar este indicador.</p>}</section>;
}

function BarraComparativa({ etiqueta, inicial, actual, unidad, color }: { etiqueta: string; inicial: number; actual: number; unidad: string; color: string }) {
    const maximo = Math.max(inicial, actual, 1); const variacion = actual - inicial;
    return <div><div className="mb-1.5 flex items-center justify-between"><span className="text-[10.5px] font-bold text-ink dark:text-ink-dark">{etiqueta}</span><span className={clsx('text-[10px] font-bold', variacion < 0 ? 'text-brand-green-dark dark:text-brand-green' : variacion > 0 ? 'text-brand-orange' : 'text-ink-muted')}>{variacion === 0 ? 'Sin cambio' : cambio(actual, inicial, ` ${unidad}`)}</span></div><Barra etiqueta="Inicio" valor={inicial} maximo={maximo} unidad={unidad} color="bg-ink-muted/30" /><Barra etiqueta="Ahora" valor={actual} maximo={maximo} unidad={unidad} color={color} /></div>;
}
function Barra({ etiqueta, valor, maximo, unidad, color }: { etiqueta: string; valor: number; maximo: number; unidad: string; color: string }) { return <div className="mb-1.5 flex items-center gap-2"><span className="w-10 text-[9px] text-ink-muted dark:text-ink-muted-dark">{etiqueta}</span><div className="h-2 flex-1 overflow-hidden rounded-full bg-black/[.06] dark:bg-white/[.07]"><div className={clsx('h-full rounded-full', color)} style={{ width: `${Math.max((valor / maximo) * 100, 4)}%` }} /></div><span className="w-16 text-right text-[9.5px] font-semibold text-ink dark:text-ink-dark">{n(valor, ` ${unidad}`)}</span></div>; }

function Constancia({ adherencia, objetivo }: { adherencia: Progreso['adherencia']; objetivo: Progreso['objetivo'] }) {
    const porcentaje = Math.max(0, Math.min(100, Number(adherencia.porcentaje_adherencia ?? 0)));
    return <section className="rounded-2xl border border-brand-green/20 bg-brand-green/[.04] p-4 dark:bg-brand-green/[.07]"><div className="flex items-start justify-between gap-3"><div><p className="text-[9px] font-bold uppercase tracking-[.14em] text-brand-green-dark dark:text-brand-green">Pequeños pasos</p><h3 className="mt-0.5 text-[13px] font-bold text-ink dark:text-ink-dark">Constancia de esta semana</h3><p className="mt-0.5 text-[10px] text-ink-muted dark:text-ink-muted-dark">Cada comida registrada cuenta para tu acompañamiento.</p></div><div className="relative flex h-16 w-16 items-center justify-center rounded-full" style={{ background: `conic-gradient(#20b52b ${porcentaje}%, rgba(32,181,43,.13) 0)` }}><div className="flex h-12 w-12 items-center justify-center rounded-full bg-surface-card text-[13px] font-bold text-brand-green-dark dark:bg-surface-card-dark dark:text-brand-green">{n(porcentaje)}%</div></div></div><div className="mt-4 grid grid-cols-3 gap-2"><MiniDato valor={adherencia.completadas} etiqueta="completadas" /><MiniDato valor={adherencia.parciales} etiqueta="parciales" /><MiniDato valor={adherencia.pendientes} etiqueta="por registrar" alerta={adherencia.pendientes > 0} /></div><div className="mt-3 rounded-xl border border-brand-green/15 bg-surface-card/60 px-3 py-2.5 text-[10px] dark:bg-surface-card-dark/60"><span className="font-semibold text-brand-green-dark dark:text-brand-green">Tu enfoque:</span> <span className="capitalize text-ink-muted dark:text-ink-muted-dark">{objetivo.objetivo_principal?.replaceAll('_', ' ') ?? 'definir tu objetivo con nutrición'}</span></div></section>;
}
function MiniDato({ valor, etiqueta, alerta = false }: { valor: number; etiqueta: string; alerta?: boolean }) { return <div className="rounded-xl bg-surface-card/70 px-2 py-2 text-center dark:bg-surface-card-dark/70"><p className={clsx('text-[14px] font-bold', alerta ? 'text-brand-orange' : 'text-brand-green-dark dark:text-brand-green')}>{valor}</p><p className="mt-0.5 text-[8.5px] leading-tight text-ink-muted dark:text-ink-muted-dark">{etiqueta}</p></div>; }

const colores: Record<string, { bg: string; icon: string; border: string }> = { green: { bg: 'bg-brand-green/[.05] dark:bg-brand-green/[.07]', icon: 'bg-brand-green/15 text-brand-green-dark dark:text-brand-green', border: 'border-brand-green/20' }, patient: { bg: 'bg-brand-patient/[.05] dark:bg-brand-patient/[.07]', icon: 'bg-brand-patient/15 text-brand-patient dark:text-brand-patient-light', border: 'border-brand-patient/20' }, orange: { bg: 'bg-brand-orange/[.05] dark:bg-brand-orange/[.07]', icon: 'bg-brand-orange/15 text-brand-orange', border: 'border-brand-orange/20' }, red: { bg: 'bg-category-fruits/[.05] dark:bg-category-fruits/[.07]', icon: 'bg-category-fruits/15 text-category-fruits', border: 'border-category-fruits/20' } };
function Metrica({ icon, titulo, valor, detalle, cambio: valorCambio, unidad = '', porcentaje, tono, texto = false }: { icon: React.ReactNode; titulo: string; valor: string; detalle: string; cambio?: number | null; unidad?: string; porcentaje?: number; tono: string; texto?: boolean }) { const color = colores[tono] ?? colores.green; const Icono = valorCambio === null || valorCambio === undefined ? null : valorCambio < 0 ? ArrowDown : valorCambio > 0 ? ArrowUp : ArrowRight; return <div className={clsx('rounded-xl border p-4', color.bg, color.border)}><div className="flex items-center gap-2"><div className={clsx('flex h-7 w-7 items-center justify-center rounded-lg', color.icon)}>{icon}</div><span className="text-[9.5px] font-bold uppercase tracking-wider text-ink-muted dark:text-ink-muted-dark">{titulo}</span></div><p className={clsx('mt-2.5 font-bold text-ink dark:text-ink-dark', texto ? 'text-[12px] capitalize' : 'text-[18px]')}>{valor}</p>{Icono && <div className="mt-1.5 flex w-fit items-center gap-1 rounded-md bg-black/[.04] px-2 py-0.5 text-[10px] font-semibold text-ink-muted dark:bg-white/[.06] dark:text-ink-muted-dark"><Icono size={11} />{valorCambio && valorCambio > 0 ? '+' : ''}{n(valorCambio ?? null, unidad)}</div>}{porcentaje !== undefined && <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-black/[.06] dark:bg-white/[.06]"><div className="h-full rounded-full bg-brand-green" style={{ width: `${porcentaje}%` }} /></div>}<p className="mt-1.5 text-[10px] text-ink-muted/70 dark:text-ink-muted-dark/70">{detalle}</p></div>; }
