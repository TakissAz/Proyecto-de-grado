import { useForm } from '@inertiajs/react';
import { CalendarClock, CheckCircle2, ClipboardCopy, Clock3, Save, Settings2, UserRound, X } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import clsx from 'clsx';
import PortalModal from '@/Components/ui/portal-modal';

export type HorarioDisponible = {
    dia_semana: number;
    dia_nombre?: string;
    tipo_comida: string;
    hora_desde: string;
    hora_hasta: string;
    hora_propuesta?: string;
    observaciones: string | null;
};

export type DisponibilidadHorariaResumen = {
    completo: boolean;
    total_registros: number;
    horarios: HorarioDisponible[];
    ultima_actualizacion: string | null;
    actualizado_por: { nombre: string; rol: string } | null;
};

type Props = {
    disponibilidad: DisponibilidadHorariaResumen;
    submitUrl: string;
    modo: 'paciente' | 'nutricionista';
    presentacion?: 'panel' | 'modal';
    diaInicial?: number;
};

const DIAS = [
    { numero: 1, nombre: 'Lunes', corto: 'Lun' },
    { numero: 2, nombre: 'Martes', corto: 'Mar' },
    { numero: 3, nombre: 'Miércoles', corto: 'Mié' },
    { numero: 4, nombre: 'Jueves', corto: 'Jue' },
    { numero: 5, nombre: 'Viernes', corto: 'Vie' },
    { numero: 6, nombre: 'Sábado', corto: 'Sáb' },
    { numero: 7, nombre: 'Domingo', corto: 'Dom' },
];

const TIPOS = [
    { tipo: 'desayuno', etiqueta: 'Desayuno', desde: '07:00', hasta: '08:30' },
    { tipo: 'almuerzo', etiqueta: 'Almuerzo', desde: '12:00', hasta: '13:30' },
    { tipo: 'merienda', etiqueta: 'Merienda', desde: '16:00', hasta: '17:30' },
    { tipo: 'cena', etiqueta: 'Cena', desde: '19:00', hasta: '20:30' },
];

const hora = (valor?: string | null) => String(valor ?? '').slice(0, 5);

function construirSemana(disponibilidad: DisponibilidadHorariaResumen): HorarioDisponible[] {
    const guardados = new Map(
        disponibilidad.horarios.map(item => [`${item.dia_semana}|${item.tipo_comida}`, item]),
    );

    return DIAS.flatMap(dia => TIPOS.map(tipo => {
        const guardado = guardados.get(`${dia.numero}|${tipo.tipo}`);

        return {
            dia_semana: dia.numero,
            tipo_comida: tipo.tipo,
            hora_desde: hora(guardado?.hora_desde) || tipo.desde,
            hora_hasta: hora(guardado?.hora_hasta) || tipo.hasta,
            observaciones: guardado?.observaciones ?? '',
        };
    }));
}

const fechaHora = (valor: string | null) => {
    if (!valor) return null;
    return new Intl.DateTimeFormat('es-BO', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(valor));
};

export default function DisponibilidadHorariaSemanal({ disponibilidad, submitUrl, modo, presentacion = 'panel', diaInicial = 1 }: Props) {
    const diaPreferido = Math.max(1, Math.min(7, diaInicial));
    const [diaActivo, setDiaActivo] = useState(diaPreferido);
    const [modalAbierto, setModalAbierto] = useState(false);
    const { data, setData, put, processing, errors, clearErrors } = useForm<{ horarios: HorarioDisponible[] }>({
        horarios: construirSemana(disponibilidad),
    });

    useEffect(() => {
        setData('horarios', construirSemana(disponibilidad));
    }, [disponibilidad]);

    useEffect(() => {
        setDiaActivo(diaPreferido);
    }, [diaPreferido]);

    const horariosDia = useMemo(
        () => data.horarios.filter(item => item.dia_semana === diaActivo),
        [data.horarios, diaActivo],
    );
    const primerError = Object.values(errors)[0];

    const actualizar = (tipo: string, campo: 'hora_desde' | 'hora_hasta' | 'observaciones', valor: string) => {
        clearErrors();
        setData('horarios', data.horarios.map(item => (
            item.dia_semana === diaActivo && item.tipo_comida === tipo
                ? { ...item, [campo]: valor }
                : item
        )));
    };

    const copiarATodaLaSemana = () => {
        const plantilla = new Map(horariosDia.map(item => [item.tipo_comida, item]));
        setData('horarios', data.horarios.map(item => {
            const origen = plantilla.get(item.tipo_comida);
            return origen
                ? { ...item, hora_desde: origen.hora_desde, hora_hasta: origen.hora_hasta, observaciones: origen.observaciones }
                : item;
        }));
    };

    const guardar = () => {
        const invalido = data.horarios.find(item => !item.hora_desde || !item.hora_hasta || item.hora_hasta <= item.hora_desde);
        if (invalido) {
            setDiaActivo(invalido.dia_semana);
            return;
        }

        put(submitUrl, {
            preserveScroll: true,
            onSuccess: () => {
                if (presentacion === 'modal') setModalAbierto(false);
            },
        });
    };

    const tituloAyuda = modo === 'paciente'
        ? 'Indica cuándo tienes tiempo para comer. Tu nutricionista utilizará estos rangos para preparar el horario semanal.'
        : 'Registra o ajusta la disponibilidad informada por la paciente antes de generar su plan semanal.';
    const nombreDiaPreferido = DIAS.find(dia => dia.numero === diaPreferido)?.nombre ?? 'Lunes';

    const formulario = (
        <section className="overflow-hidden rounded-2xl border border-brand-green/20 bg-surface-card dark:bg-surface-card-dark">
            <header className="border-b border-surface-border bg-brand-green/[0.045] px-4 py-4 dark:border-surface-border-dark dark:bg-brand-green/[0.06] sm:px-5">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="flex items-start gap-3">
                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-green/15 text-brand-green-dark dark:text-brand-green">
                            <CalendarClock size={19} />
                        </div>
                        <div>
                            <div className="flex flex-wrap items-center gap-2">
                                <h3 className="text-[14px] font-bold text-ink dark:text-ink-dark">Disponibilidad semanal para las comidas</h3>
                                <span className={clsx(
                                    'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[9px] font-bold uppercase tracking-wide',
                                    disponibilidad.completo
                                        ? 'bg-brand-green/15 text-brand-green-dark dark:text-brand-green'
                                        : 'bg-brand-orange/15 text-brand-orange',
                                )}>
                                    {disponibilidad.completo ? <CheckCircle2 size={11} /> : <Clock3 size={11} />}
                                    {disponibilidad.completo ? 'Completa' : 'Pendiente'}
                                </span>
                            </div>
                            <p className="mt-1 max-w-3xl text-[11px] leading-relaxed text-ink-muted dark:text-ink-muted-dark">{tituloAyuda}</p>
                            {presentacion === 'modal' && <p className="mt-1 text-[9.5px] font-medium text-brand-green-dark dark:text-brand-green">El plan inicia en {nombreDiaPreferido}; se muestran primero los rangos de ese día.</p>}
                            {disponibilidad.actualizado_por && (
                                <p className="mt-1.5 flex items-center gap-1 text-[9.5px] font-medium text-ink-muted dark:text-ink-muted-dark">
                                    <UserRound size={11} /> Última actualización por {disponibilidad.actualizado_por.nombre} ({disponibilidad.actualizado_por.rol})
                                    {disponibilidad.ultima_actualizacion ? ` · ${fechaHora(disponibilidad.ultima_actualizacion)}` : ''}
                                </p>
                            )}
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        <button type="button" onClick={copiarATodaLaSemana}
                            className="inline-flex items-center gap-1.5 rounded-xl border border-brand-green/25 bg-white/70 px-3 py-2 text-[10.5px] font-bold text-brand-green-dark transition hover:bg-brand-green/10 dark:bg-black/15 dark:text-brand-green">
                            <ClipboardCopy size={13} /> Copiar este día a toda la semana
                        </button>
                        {presentacion === 'modal' && <button type="button" onClick={() => setModalAbierto(false)} aria-label="Cerrar disponibilidad" className="flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted transition hover:bg-black/[0.05] dark:text-ink-muted-dark dark:hover:bg-white/[0.06]"><X size={17}/></button>}
                    </div>
                </div>
            </header>

            <div className="p-4 sm:p-5">
                <div className="overflow-x-auto">
                    <div className="grid min-w-[620px] grid-cols-7 gap-1.5 rounded-xl bg-black/[0.025] p-1.5 dark:bg-white/[0.03]">
                        {DIAS.map(dia => (
                            <button key={dia.numero} type="button" onClick={() => setDiaActivo(dia.numero)}
                                className={clsx(
                                    'rounded-lg px-2 py-2 text-[10.5px] font-bold transition',
                                    diaActivo === dia.numero
                                        ? 'bg-surface-card text-brand-green-dark shadow-sm dark:bg-surface-card-dark dark:text-brand-green'
                                        : 'text-ink-muted hover:text-ink dark:text-ink-muted-dark dark:hover:text-ink-dark',
                                )}>
                                <span className="sm:hidden">{dia.corto}</span><span className="hidden sm:inline">{dia.nombre}</span>
                            </button>
                        ))}
                    </div>
                </div>

                <div className="mt-4 grid gap-3 md:grid-cols-2">
                    {horariosDia.map(item => {
                        const tipo = TIPOS.find(tipoItem => tipoItem.tipo === item.tipo_comida)!;
                        const invalido = Boolean(item.hora_desde && item.hora_hasta && item.hora_hasta <= item.hora_desde);

                        return (
                            <article key={item.tipo_comida} className={clsx('rounded-xl border p-3.5', invalido ? 'border-category-fruits/40 bg-category-fruits/[0.035]' : 'border-surface-border bg-black/[0.012] dark:border-surface-border-dark dark:bg-white/[0.018]')}>
                                <div className="flex items-center justify-between gap-2">
                                    <p className="text-[11.5px] font-bold text-ink dark:text-ink-dark">{tipo.etiqueta}</p>
                                    <p className="text-[9px] font-semibold text-ink-muted dark:text-ink-muted-dark">Rango disponible</p>
                                </div>
                                <div className="mt-2 grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                                    <label className="space-y-1"><span className="text-[9px] font-semibold text-ink-muted">Desde</span><input type="time" value={item.hora_desde} onChange={event => actualizar(item.tipo_comida, 'hora_desde', event.target.value)} className="w-full rounded-lg border-surface-border bg-surface-card px-2.5 py-2 text-[11px] dark:border-surface-border-dark dark:bg-surface-card-dark" /></label>
                                    <span className="mt-5 text-[10px] text-ink-muted">a</span>
                                    <label className="space-y-1"><span className="text-[9px] font-semibold text-ink-muted">Hasta</span><input type="time" value={item.hora_hasta} onChange={event => actualizar(item.tipo_comida, 'hora_hasta', event.target.value)} className="w-full rounded-lg border-surface-border bg-surface-card px-2.5 py-2 text-[11px] dark:border-surface-border-dark dark:bg-surface-card-dark" /></label>
                                </div>
                                <input type="text" value={item.observaciones ?? ''} onChange={event => actualizar(item.tipo_comida, 'observaciones', event.target.value)} maxLength={255} placeholder="Observación opcional: trabajo, universidad, traslado…" className="mt-2 w-full rounded-lg border-surface-border bg-surface-card px-2.5 py-2 text-[10.5px] dark:border-surface-border-dark dark:bg-surface-card-dark" />
                                {invalido && <p className="mt-1.5 text-[9.5px] font-semibold text-category-fruits">La hora final debe ser posterior a la inicial.</p>}
                            </article>
                        );
                    })}
                </div>

                <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-surface-border pt-4 dark:border-surface-border-dark">
                    <p className="max-w-2xl text-[10px] leading-relaxed text-ink-muted dark:text-ink-muted-dark">
                        El plan utiliza la hora de inicio de cada rango como horario sugerido. Al guardar, los horarios se actualizan en los planes vigentes; los planes finalizados se conservan sin cambios.
                    </p>
                    <button type="button" onClick={guardar} disabled={processing}
                        className="inline-flex items-center gap-2 rounded-xl bg-brand-green px-4 py-2.5 text-[11px] font-bold text-white transition hover:brightness-95 disabled:cursor-not-allowed disabled:opacity-60">
                        <Save size={14} /> {processing ? 'Guardando…' : 'Guardar disponibilidad'}
                    </button>
                </div>
                {primerError && <p className="mt-2 text-[10.5px] font-semibold text-category-fruits">{primerError}</p>}
            </div>
        </section>
    );

    if (presentacion !== 'modal') return formulario;

    return (
        <>
            <section className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-surface-border bg-black/[0.015] px-4 py-3.5 dark:border-surface-border-dark dark:bg-white/[0.02]">
                <div className="flex min-w-0 items-center gap-3">
                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-green/15 text-brand-green-dark dark:text-brand-green"><CalendarClock size={17}/></span>
                    <div>
                        <div className="flex flex-wrap items-center gap-2"><p className="text-[12px] font-bold text-ink dark:text-ink-dark">Horarios disponibles de la paciente</p><span className={clsx('rounded-full px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-wide', disponibilidad.completo ? 'bg-brand-green/15 text-brand-green-dark dark:text-brand-green' : 'bg-brand-orange/15 text-brand-orange')}>{disponibilidad.completo ? 'Completa' : 'Pendiente'}</span></div>
                        <p className="mt-0.5 text-[10px] text-ink-muted dark:text-ink-muted-dark">Se usan en la orientación nutricional y para asignar cada comida del plan.</p>
                    </div>
                </div>
                <button type="button" onClick={() => { setDiaActivo(diaPreferido); setModalAbierto(true); }} className="inline-flex items-center gap-1.5 rounded-xl bg-brand-green px-3.5 py-2 text-[10.5px] font-bold text-white transition hover:brightness-95"><Settings2 size={13}/> Configurar horarios</button>
            </section>

            {modalAbierto && <PortalModal>
                <div className="fixed inset-0 z-[1000] flex items-center justify-center overflow-y-auto bg-black/65 p-4 backdrop-blur-sm" onMouseDown={() => setModalAbierto(false)}>
                    <div className="max-h-[92vh] w-full max-w-5xl overflow-y-auto rounded-2xl" onMouseDown={event => event.stopPropagation()}>{formulario}</div>
                </div>
            </PortalModal>}
        </>
    );
}
