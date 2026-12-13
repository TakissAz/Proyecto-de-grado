import { router } from '@inertiajs/react';
import { CalendarRange, Filter, RotateCcw } from 'lucide-react';
import { FormEvent, useEffect, useState } from 'react';

interface Opcion {
    valor: string;
    etiqueta: string;
}

interface Props {
    routeName: string;
    filtros: {
        desde?: string;
        hasta?: string;
        segmento?: string;
    };
    segmentoClave: string;
    segmentoEtiqueta: string;
    opciones: Opcion[];
    acento?: 'green' | 'blue' | 'orange' | 'purple';
}

const estilos = {
    green: {
        boton: 'bg-brand-green text-white hover:bg-brand-green-dark',
        suave: 'border-brand-green/25 bg-brand-green/[.06] text-brand-green-dark dark:text-brand-green',
        foco: 'focus:border-brand-green/55 focus:ring-brand-green/10',
    },
    blue: {
        boton: 'bg-info text-white hover:bg-info/90',
        suave: 'border-info/25 bg-info/[.06] text-info',
        foco: 'focus:border-info/55 focus:ring-info/10',
    },
    orange: {
        boton: 'bg-brand-orange text-white hover:bg-brand-orange/90',
        suave: 'border-brand-orange/25 bg-brand-orange/[.06] text-brand-orange',
        foco: 'focus:border-brand-orange/55 focus:ring-brand-orange/10',
    },
    purple: {
        boton: 'bg-category-dairy text-white hover:bg-category-dairy/90',
        suave: 'border-category-dairy/25 bg-category-dairy/[.06] text-category-dairy',
        foco: 'focus:border-category-dairy/55 focus:ring-category-dairy/10',
    },
};

const fechaLocal = (fecha: Date) => {
    const year = fecha.getFullYear();
    const month = String(fecha.getMonth() + 1).padStart(2, '0');
    const day = String(fecha.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
};

export default function DashboardFiltros({
    routeName,
    filtros,
    segmentoClave,
    segmentoEtiqueta,
    opciones,
    acento = 'green',
}: Props) {
    const [desde, setDesde] = useState(filtros.desde ?? '');
    const [hasta, setHasta] = useState(filtros.hasta ?? '');
    const [segmento, setSegmento] = useState(filtros.segmento ?? '');
    const color = estilos[acento];
    const activos = [desde, hasta, segmento].filter(Boolean).length;

    useEffect(() => {
        setDesde(filtros.desde ?? '');
        setHasta(filtros.hasta ?? '');
        setSegmento(filtros.segmento ?? '');
    }, [filtros.desde, filtros.hasta, filtros.segmento]);

    const navegar = (valores: { desde?: string; hasta?: string; segmento?: string }) => {
        const parametros = Object.fromEntries(Object.entries({
            desde: valores.desde,
            hasta: valores.hasta,
            [segmentoClave]: valores.segmento,
        }).filter(([, valor]) => valor));

        router.get(route(routeName), parametros, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const aplicar = (evento: FormEvent) => {
        evento.preventDefault();
        navegar({ desde, hasta, segmento });
    };

    const periodoRapido = (tipo: 'mes' | '30_dias') => {
        const hoy = new Date();
        const inicio = tipo === 'mes'
            ? new Date(hoy.getFullYear(), hoy.getMonth(), 1)
            : new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate() - 29);
        const siguiente = { desde: fechaLocal(inicio), hasta: fechaLocal(hoy), segmento };
        setDesde(siguiente.desde);
        setHasta(siguiente.hasta);
        navegar(siguiente);
    };

    const limpiar = () => {
        setDesde('');
        setHasta('');
        setSegmento('');
        navegar({});
    };

    const campo = `w-full rounded-xl border border-surface-border bg-surface-card px-3 py-2 text-[11px] text-ink outline-none transition focus:ring-2 dark:border-surface-border-dark dark:bg-surface-card-dark dark:text-ink-dark ${color.foco}`;

    return (
        <form onSubmit={aplicar} className="rounded-2xl border border-surface-border bg-surface-card p-4 dark:border-surface-border-dark dark:bg-surface-card-dark">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-2">
                    <div className={`flex h-9 w-9 items-center justify-center rounded-xl border ${color.suave}`}>
                        <Filter size={16} />
                    </div>
                    <div>
                        <div className="flex items-center gap-2">
                            <h2 className="text-[12px] font-bold text-ink dark:text-ink-dark">Filtrar información del panel</h2>
                            {activos > 0 && <span className={`rounded-full border px-2 py-0.5 text-[8.5px] font-bold ${color.suave}`}>{activos} activos</span>}
                        </div>
                        <p className="text-[9.5px] text-ink-muted dark:text-ink-muted-dark">Las métricas, listados y resultados se actualizan con el mismo contexto.</p>
                    </div>
                </div>
                <div className="flex flex-wrap gap-1.5">
                    <button type="button" onClick={() => periodoRapido('mes')} className={`rounded-lg border px-2.5 py-1.5 text-[9.5px] font-semibold ${color.suave}`}>Este mes</button>
                    <button type="button" onClick={() => periodoRapido('30_dias')} className={`rounded-lg border px-2.5 py-1.5 text-[9.5px] font-semibold ${color.suave}`}>Últimos 30 días</button>
                </div>
            </div>

            <div className="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-[1fr_1fr_1.25fr_auto]">
                <label>
                    <span className="mb-1 block text-[9px] font-bold uppercase tracking-wider text-ink-muted">Desde</span>
                    <input type="date" value={desde} max={hasta || undefined} onChange={(e) => setDesde(e.target.value)} className={campo} />
                </label>
                <label>
                    <span className="mb-1 block text-[9px] font-bold uppercase tracking-wider text-ink-muted">Hasta</span>
                    <input type="date" value={hasta} min={desde || undefined} onChange={(e) => setHasta(e.target.value)} className={campo} />
                </label>
                <label>
                    <span className="mb-1 block text-[9px] font-bold uppercase tracking-wider text-ink-muted">{segmentoEtiqueta}</span>
                    <select value={segmento} onChange={(e) => setSegmento(e.target.value)} className={campo}>
                        <option value="">Todos</option>
                        {opciones.map((opcion) => <option key={opcion.valor} value={opcion.valor}>{opcion.etiqueta}</option>)}
                    </select>
                </label>
                <div className="flex items-end gap-2">
                    <button type="submit" className={`inline-flex h-[35px] items-center gap-1.5 rounded-xl px-4 text-[10px] font-bold transition ${color.boton}`}>
                        <CalendarRange size={13} /> Aplicar
                    </button>
                    <button type="button" onClick={limpiar} disabled={activos === 0} title="Limpiar filtros" className="flex h-[35px] w-[35px] items-center justify-center rounded-xl border border-surface-border text-ink-muted transition hover:bg-black/[.03] disabled:opacity-35 dark:border-surface-border-dark dark:hover:bg-white/[.04]">
                        <RotateCcw size={13} />
                    </button>
                </div>
            </div>
        </form>
    );
}
