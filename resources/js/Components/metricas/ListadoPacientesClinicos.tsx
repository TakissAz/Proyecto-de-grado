import { Link } from '@inertiajs/react';
import { Search, SlidersHorizontal, Users, X } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';

export type FiltrosGraficas = {
    pmosEstado: string;
    riEstado: string;
    citaEstado: string;
    fenotipoPmos: string;
    gradoRi: string;
};

type PacienteClinico = {
    id: number;
    nombre: string;
    ci: string;
    estado_cuenta: string;
    rol: string;
    ultima_consulta: string | null;
    pmos: { estado: string; fenotipo: string; pendiente: boolean };
    ri: { estado: string; grado: string; pendiente: boolean };
    filtros: { pmos_estado: string; ri_estado: string; cita_estados: string[]; motivo_clinico: string; fenotipo_pmos: string; grado_ri: string };
};

const fecha = (valor: string | null) => valor
    ? new Date(`${valor}T12:00:00`).toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' })
    : 'Sin consulta registrada';

const etiquetasFiltros: Record<keyof FiltrosGraficas, Record<string, string>> = {
    pmosEstado: { confirmado: 'SOMP confirmado', no_confirmado: 'SOMP no confirmado', en_estudio: 'SOMP en estudio' },
    riEstado: { confirmado: 'RI confirmada', no_confirmado: 'RI no confirmada', en_estudio: 'RI sin evaluar' },
    citaEstado: { pendiente: 'Cita pendiente', atendida: 'Cita atendida', cancelada: 'Cita cancelada o reprogramada' },
    fenotipoPmos: { a: 'Fenotipo A', b: 'Fenotipo B', c: 'Fenotipo C', d: 'Fenotipo D', no_clasificado: 'Sin fenotipo' },
    gradoRi: { leve: 'RI leve', moderada: 'RI moderada', severa: 'RI severa', no_evaluada: 'RI no evaluada' },
};

export default function ListadoPacientesClinicos({ pacientes, filtrosGraficas, onLimpiarGraficas }: { pacientes: PacienteClinico[]; filtrosGraficas: FiltrosGraficas; onLimpiarGraficas: () => void }) {
    const [busqueda, setBusqueda] = useState('');
    const [estado, setEstado] = useState('todos');
    const [pagina, setPagina] = useState(1);
    const porPagina = 10;
    const filtrosActivos = (Object.entries(filtrosGraficas) as [keyof FiltrosGraficas, string][]).filter(([, valor]) => valor);
    const visibles = useMemo(() => pacientes.filter((paciente) => {
        const texto = `${paciente.nombre} ${paciente.ci}`.toLowerCase();
        const coincideBusqueda = texto.includes(busqueda.trim().toLowerCase());
        const coincideEstado = estado === 'todos'
            || (estado === 'pmos_confirmado' && paciente.pmos.estado === 'Confirmado')
            || (estado === 'ri_confirmada' && paciente.ri.estado === 'Confirmada')
            || (estado === 'pendiente' && (paciente.pmos.pendiente || paciente.ri.pendiente));
        const coincideGraficas = (!filtrosGraficas.pmosEstado || paciente.filtros.pmos_estado === filtrosGraficas.pmosEstado)
            && (!filtrosGraficas.riEstado || paciente.filtros.ri_estado === filtrosGraficas.riEstado)
            && (!filtrosGraficas.citaEstado || paciente.filtros.cita_estados.includes(filtrosGraficas.citaEstado))
            && (!filtrosGraficas.fenotipoPmos || paciente.filtros.fenotipo_pmos === filtrosGraficas.fenotipoPmos)
            && (!filtrosGraficas.gradoRi || paciente.filtros.grado_ri === filtrosGraficas.gradoRi);

        return coincideBusqueda && coincideEstado && coincideGraficas;
    }), [busqueda, estado, pacientes, filtrosGraficas]);
    useEffect(() => setPagina(1), [busqueda, estado, filtrosGraficas]);
    const totalPaginas = Math.max(1, Math.ceil(visibles.length / porPagina));
    const pacientesPagina = visibles.slice((pagina - 1) * porPagina, pagina * porPagina);

    return (
        <section className="overflow-hidden rounded-2xl border border-surface-border dark:border-surface-border-dark">
            <header className="flex flex-wrap items-center justify-between gap-3 border-b border-surface-border bg-black/[.012] px-5 py-4 dark:border-surface-border-dark dark:bg-white/[.02]">
                <div className="flex items-center gap-3"><div className="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-orange/10 text-brand-orange"><Users size={18} /></div><div><h2 className="text-[14px] font-bold">Pacientes incluidos en el análisis</h2><p className="text-[10.5px] text-ink-muted">El listado se actualiza con los filtros que selecciones en las gráficas.</p></div></div>
                <span className="rounded-full bg-brand-orange/10 px-2.5 py-1 text-[9px] font-bold text-brand-orange">{visibles.length} paciente{visibles.length === 1 ? '' : 's'}</span>
            </header>

            {filtrosActivos.length > 0 && <div className="flex flex-wrap items-center gap-2 border-b border-surface-border/70 bg-brand-orange/[.035] px-5 py-2.5 dark:border-surface-border-dark"><SlidersHorizontal size={13} className="text-brand-orange" /><span className="text-[9.5px] font-bold text-ink-muted">Filtros de gráficas:</span>{filtrosActivos.map(([clave, valor]) => <span key={clave} className="rounded-full border border-brand-orange/20 bg-surface-card px-2 py-1 text-[9px] font-semibold text-brand-orange dark:bg-surface-card-dark">{etiquetasFiltros[clave][valor]}</span>)}<button type="button" onClick={onLimpiarGraficas} className="ml-auto inline-flex items-center gap-1 text-[9.5px] font-bold text-ink-muted hover:text-brand-orange"><X size={12} /> Limpiar</button></div>}

            <div className="flex flex-wrap gap-2 border-b border-surface-border/70 px-5 py-3 dark:border-surface-border-dark"><label className="relative min-w-[220px] flex-1"><Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted" /><input value={busqueda} onChange={(event) => setBusqueda(event.target.value)} placeholder="Buscar por paciente o CI" className="w-full rounded-lg border border-surface-border bg-surface-card py-2 pl-9 pr-3 text-[10.5px] outline-none focus:border-brand-orange/50 dark:border-surface-border-dark dark:bg-surface-card-dark" /></label><select value={estado} onChange={(event) => setEstado(event.target.value)} className="rounded-lg border border-surface-border bg-surface-card px-3 py-2 text-[10.5px] font-semibold outline-none focus:border-brand-orange/50 dark:border-surface-border-dark dark:bg-surface-card-dark"><option value="todos">Todas las valoraciones</option><option value="pmos_confirmado">SOMP confirmado</option><option value="ri_confirmada">RI confirmada</option><option value="pendiente">Con validación pendiente</option></select></div>

            <div className="overflow-x-auto"><table className="w-full min-w-[880px] text-left"><thead className="border-b border-surface-border text-[9px] font-bold uppercase tracking-wider text-ink-muted dark:border-surface-border-dark"><tr><th className="px-5 py-3">Paciente / usuario</th><th className="px-4 py-3">Pertenece a</th><th className="px-4 py-3">Última consulta</th><th className="px-4 py-3">SOMP</th><th className="px-4 py-3">Resistencia a la insulina</th><th className="px-5 py-3 text-right">Acción</th></tr></thead><tbody>{pacientesPagina.map((paciente) => <tr key={paciente.id} className="border-b border-surface-border/70 last:border-0 dark:border-surface-border-dark"><td className="px-5 py-3"><p className="text-[11.5px] font-bold">{paciente.nombre}</p><p className="mt-0.5 text-[9.5px] text-ink-muted">CI: {paciente.ci} <span className="mx-1">·</span> Cuenta {paciente.estado_cuenta}</p></td><td className="px-4 py-3"><span className="rounded-full bg-brand-orange/10 px-2 py-1 text-[9px] font-bold text-brand-orange">{paciente.rol}</span><p className="mt-1 text-[9px] text-ink-muted">Atención endocrinológica</p></td><td className="px-4 py-3 text-[10px] text-ink-muted">{fecha(paciente.ultima_consulta)}</td><td className="px-4 py-3"><p className="text-[10.5px] font-bold">{paciente.pmos.estado}</p><p className="mt-0.5 text-[9px] text-ink-muted">{paciente.pmos.fenotipo}{paciente.pmos.pendiente ? ' · Por validar' : ''}</p></td><td className="px-4 py-3"><p className="text-[10.5px] font-bold">{paciente.ri.estado}</p><p className="mt-0.5 text-[9px] text-ink-muted">{paciente.ri.grado}{paciente.ri.pendiente ? ' · Por validar' : ''}</p></td><td className="px-5 py-3 text-right"><Link href={`/endocrinologo/pacientes/${paciente.id}`} className="text-[10px] font-bold text-brand-orange hover:underline">Ver perfil</Link></td></tr>)}{!visibles.length && <tr><td colSpan={6} className="px-5 py-10 text-center text-[11px] text-ink-muted">No hay pacientes que coincidan con estos filtros.</td></tr>}</tbody></table></div>
            <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-surface-border px-5 py-3 dark:border-surface-border-dark"><p className="text-[10px] text-ink-muted">Mostrando {visibles.length ? (pagina - 1) * porPagina + 1 : 0}–{Math.min(pagina * porPagina, visibles.length)} de {visibles.length}</p><div className="flex items-center gap-1"><button type="button" disabled={pagina === 1} onClick={() => setPagina((actual) => Math.max(1, actual - 1))} className="rounded-lg border border-surface-border px-2 py-1 text-[10px] font-bold text-ink-muted disabled:opacity-40 dark:border-surface-border-dark">Anterior</button>{Array.from({ length: totalPaginas }, (_, indice) => indice + 1).slice(Math.max(0, pagina - 3), pagina + 2).map((numero) => <button type="button" key={numero} onClick={() => setPagina(numero)} className={numero === pagina ? 'h-7 min-w-7 rounded-lg bg-brand-orange px-2 text-[10px] font-bold text-white' : 'h-7 min-w-7 rounded-lg px-2 text-[10px] font-bold text-ink-muted hover:bg-black/[.04] dark:hover:bg-white/[.05]'}>{numero}</button>)}<button type="button" disabled={pagina === totalPaginas} onClick={() => setPagina((actual) => Math.min(totalPaginas, actual + 1))} className="rounded-lg border border-surface-border px-2 py-1 text-[10px] font-bold text-ink-muted disabled:opacity-40 dark:border-surface-border-dark">Siguiente</button></div></footer>
        </section>
    );
}
