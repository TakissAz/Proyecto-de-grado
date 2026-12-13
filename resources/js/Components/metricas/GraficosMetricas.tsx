import clsx from 'clsx';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';

export type SegmentoGrafico = { etiqueta: string; valor: number; color: string; filtro?: string };

const porcentaje = (valor: number, total: number) => total > 0 ? Math.min(100, Math.round((valor / total) * 100)) : 0;

type GraficoTortaProps = {
    titulo: string;
    subtitulo: string;
    segmentos: SegmentoGrafico[];
    filtrable?: boolean;
    filtroValor?: string;
    onFiltroChange?: (valor: string) => void;
    segmentoSeleccionado?: string | null;
    onSeleccionarSegmento?: (segmento: SegmentoGrafico) => void;
};

export function GraficoTorta({ titulo, subtitulo, segmentos, filtrable = false, filtroValor, onFiltroChange, segmentoSeleccionado, onSeleccionarSegmento }: GraficoTortaProps) {
    const [filtroInterno, setFiltroInterno] = useState('');
    const filtroActivo = filtroValor ?? filtroInterno;
    const segmentosVisibles = filtroActivo
        ? segmentos.filter((segmento) => (segmento.filtro ?? segmento.etiqueta) === filtroActivo)
        : segmentos;
    const total = segmentosVisibles.reduce((suma, segmento) => suma + Number(segmento.valor || 0), 0);
    const circunferencia = 238.76;
    let acumulado = 0;
    const trazos = segmentosVisibles.filter((segmento) => segmento.valor > 0).map((segmento) => {
        const longitud = (segmento.valor / total) * circunferencia;
        const trazo = { ...segmento, longitud, desplazamiento: -acumulado };
        acumulado += longitud;
        return trazo;
    });
    const actualizarFiltro = (valor: string) => {
        if (onFiltroChange) {
            onFiltroChange(valor);
            return;
        }

        setFiltroInterno(valor);
    };

    return (
        <article className="rounded-2xl border border-surface-border p-5 dark:border-surface-border-dark">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div><h2 className="text-[14px] font-bold">{titulo}</h2><p className="mt-0.5 text-[10.5px] text-ink-muted">{subtitulo}</p></div>
                {filtrable && <label className="text-right"><span className="mb-1 block text-[8.5px] font-bold uppercase tracking-wider text-ink-muted">Mostrar</span><select value={filtroActivo} onChange={(event) => actualizarFiltro(event.target.value)} className="rounded-lg border border-surface-border bg-surface-card px-2 py-1.5 text-[9.5px] font-semibold outline-none focus:border-brand-orange/50 dark:border-surface-border-dark dark:bg-surface-card-dark"><option value="">Todas</option>{segmentos.map((segmento) => <option key={segmento.etiqueta} value={segmento.filtro ?? segmento.etiqueta}>{segmento.etiqueta}</option>)}</select></label>}
            </div>
            <div className="mt-4 flex flex-col items-center gap-5 sm:flex-row sm:items-start">
                <div className="relative shrink-0" role="img" aria-label={`${titulo}: ${total} registros`}>
                    <svg viewBox="0 0 100 100" className="h-36 w-36 -rotate-90"><circle cx="50" cy="50" r="38" fill="none" stroke="currentColor" strokeWidth="14" className="text-black/[.06] dark:text-white/[.07]" />{trazos.map((segmento) => <circle key={segmento.etiqueta} cx="50" cy="50" r="38" fill="none" stroke={segmento.color} strokeWidth="14" strokeDasharray={`${segmento.longitud} ${circunferencia - segmento.longitud}`} strokeDashoffset={segmento.desplazamiento} />)}</svg>
                    <div className="absolute inset-0 flex flex-col items-center justify-center"><b className="text-2xl">{total}</b><span className="text-[9px] font-semibold uppercase tracking-wider text-ink-muted">Total</span></div>
                </div>
                <div className="grid w-full gap-2">{segmentosVisibles.map((segmento) => <div key={segmento.etiqueta} className="flex items-center justify-between gap-2 text-[10.5px]"><span className="flex min-w-0 items-center gap-2 text-ink-muted"><span className="h-2.5 w-2.5 shrink-0 rounded-full" style={{ backgroundColor: segmento.color }} /><span className="truncate">{segmento.etiqueta}</span></span><span className="shrink-0 font-bold">{segmento.valor} <span className="font-medium text-ink-muted">· {porcentaje(segmento.valor, total)}%</span></span></div>)}</div>
            </div>
            {total === 0 && <p className="mt-3 rounded-lg bg-black/[.025] px-3 py-2 text-center text-[10px] text-ink-muted dark:bg-white/[.025]">No hay registros disponibles para esta categoría.</p>}
        </article>
    );
}

export function KpiMetrica({ icon: Icon, titulo, valor, detalle, tono }: { icon: LucideIcon; titulo: string; valor: number | string; detalle: string; tono: 'green' | 'blue' | 'orange' | 'purple' }) {
    const tonos = { green: 'bg-brand-green/10 text-brand-green-dark dark:text-brand-green', blue: 'bg-info/10 text-info', orange: 'bg-brand-orange/10 text-brand-orange', purple: 'bg-category-dairy/10 text-category-dairy' };
    return <article className="rounded-2xl border border-surface-border p-4 dark:border-surface-border-dark"><div className={clsx('flex h-9 w-9 items-center justify-center rounded-xl', tonos[tono])}><Icon size={18} /></div><p className="mt-3 text-[9.5px] font-bold uppercase tracking-wider text-ink-muted">{titulo}</p><p className="mt-1 text-2xl font-bold">{valor}</p><p className="mt-1 text-[10.5px] text-ink-muted">{detalle}</p></article>;
}

export function PanelMetrica({ icon: Icon, titulo, subtitulo, children, tono = 'green' }: { icon: LucideIcon; titulo: string; subtitulo: string; children: ReactNode; tono?: 'green' | 'blue' | 'orange' | 'purple' }) {
    const tonos = { green: 'bg-brand-green/10 text-brand-green-dark dark:text-brand-green', blue: 'bg-info/10 text-info', orange: 'bg-brand-orange/10 text-brand-orange', purple: 'bg-category-dairy/10 text-category-dairy' };
    return <article className="rounded-2xl border border-surface-border p-5 dark:border-surface-border-dark"><div className="flex items-center gap-3"><div className={clsx('flex h-9 w-9 items-center justify-center rounded-xl', tonos[tono])}><Icon size={18} /></div><div><h2 className="text-[14px] font-bold">{titulo}</h2><p className="text-[10.5px] text-ink-muted">{subtitulo}</p></div></div><div className="mt-5">{children}</div></article>;
}

export function DatoMetrica({ titulo, valor, detalle, alerta = false }: { titulo: string; valor: number | string; detalle: string; alerta?: boolean }) {
    return <div className="rounded-xl border border-surface-border/70 bg-black/[.012] p-3 dark:border-surface-border-dark dark:bg-white/[.02]"><p className="text-[9px] font-bold uppercase tracking-wider text-ink-muted">{titulo}</p><p className={clsx('mt-1 text-xl font-bold', alerta && Number(valor) > 0 && 'text-brand-orange')}>{valor}</p><p className="mt-0.5 text-[9.5px] text-ink-muted">{detalle}</p></div>;
}
