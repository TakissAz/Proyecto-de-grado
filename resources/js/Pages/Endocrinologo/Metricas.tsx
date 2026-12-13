declare const route: any;

import ListadoPacientesClinicos, { type FiltrosGraficas } from '@/Components/metricas/ListadoPacientesClinicos';
import { DatoMetrica, GraficoTorta, KpiMetrica, PanelMetrica } from '@/Components/metricas/GraficosMetricas';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { Activity, ArrowLeft, BrainCircuit, ClipboardCheck, FlaskConical, Stethoscope, Users } from 'lucide-react';
import { useState } from 'react';

type Conteos = Record<string, number>;
type PacienteClinico = {
    id: number; nombre: string; ci: string; estado_cuenta: string; rol: string; ultima_consulta: string | null;
    pmos: { estado: string; fenotipo: string; pendiente: boolean };
    ri: { estado: string; grado: string; pendiente: boolean };
    filtros: { pmos_estado: string; ri_estado: string; cita_estados: string[]; motivo_clinico: string; fenotipo_pmos: string; grado_ri: string };
};
type Props = {
    metricas: { resumen: Conteos; consultas: Conteos; pmos: Conteos & { fenotipos: Conteos }; ri: Conteos & { grados: Conteos }; citas: Conteos };
    pacientesClinicos: PacienteClinico[];
};
const n = (valor?: number) => Number(valor ?? 0);
const filtrosIniciales: FiltrosGraficas = { pmosEstado: '', riEstado: '', citaEstado: '', fenotipoPmos: '', gradoRi: '' };

export default function Metricas({ metricas: m, pacientesClinicos }: Props) {
    const [filtrosGraficas, setFiltrosGraficas] = useState<FiltrosGraficas>(filtrosIniciales);
    const filtroPara = (clave: keyof FiltrosGraficas) => ({
        filtroValor: filtrosGraficas[clave],
        onFiltroChange: (valor: string) => setFiltrosGraficas((actual) => ({ ...actual, [clave]: valor })),
    });

    return <AuthenticatedLayout title="Métricas clínicas">
        <Head title="Métricas clínicas" />
        <main className="w-full max-w-none space-y-5">
            <header className="relative overflow-hidden rounded-2xl border border-surface-border bg-surface-card p-6 dark:border-surface-border-dark dark:bg-[#1c2027]"><div className="absolute inset-y-0 left-0 w-1 bg-brand-orange" /><div className="flex flex-wrap items-center justify-between gap-4"><div className="flex items-center gap-4"><div className="hidden h-12 w-12 items-center justify-center rounded-2xl bg-brand-orange/10 text-brand-orange sm:flex"><Activity size={23} /></div><div><p className="text-[9.5px] font-bold uppercase tracking-[.18em] text-brand-orange">Análisis clínico</p><h1 className="mt-1 text-2xl font-bold tracking-tight">Métricas endocrinológicas</h1><p className="mt-1 text-[12px] text-ink-muted">Elige una categoría en cada gráfica para ver las pacientes relacionadas en el listado.</p></div></div><Link href={route('endocrinologo.dashboard')} className="inline-flex items-center gap-2 rounded-xl border border-surface-border px-4 py-2.5 text-[11px] font-bold text-ink-muted dark:border-surface-border-dark"><ArrowLeft size={14} /> Volver al dashboard</Link></div></header>

            <section className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"><KpiMetrica icon={Users} titulo="Pacientes atendidas" valor={n(m.resumen.pacientes)} detalle="Con consulta o diagnóstico registrado" tono="orange" /><KpiMetrica icon={Stethoscope} titulo="Consultas" valor={n(m.resumen.consultas)} detalle="Atenciones endocrinológicas registradas" tono="orange" /><KpiMetrica icon={BrainCircuit} titulo="SOMP confirmado" valor={n(m.resumen.pmos_confirmados)} detalle="Última valoración por paciente" tono="orange" /><KpiMetrica icon={FlaskConical} titulo="RI confirmada" valor={n(m.resumen.ri_confirmadas)} detalle="Última valoración por paciente" tono="orange" /></section>

            <section className="grid gap-5 xl:grid-cols-3"><GraficoTorta filtrable {...filtroPara('pmosEstado')} titulo="Resultado SOMP" subtitulo="Estado de la última valoración" segmentos={[{ etiqueta: 'Confirmado', valor: n(m.pmos.confirmado), color: '#22c55e', filtro: 'confirmado' }, { etiqueta: 'No confirmado', valor: n(m.pmos.no_confirmado), color: '#94a3b8', filtro: 'no_confirmado' }, { etiqueta: 'En estudio', valor: n(m.pmos.en_estudio), color: '#f59e0b', filtro: 'en_estudio' }]} /><GraficoTorta filtrable {...filtroPara('riEstado')} titulo="Resistencia a la insulina" subtitulo="Estado de la última valoración" segmentos={[{ etiqueta: 'Confirmada', valor: n(m.ri.confirmada), color: '#22c55e', filtro: 'confirmado' }, { etiqueta: 'No confirmada', valor: n(m.ri.no_confirmada), color: '#94a3b8', filtro: 'no_confirmado' }, { etiqueta: 'Sin evaluar', valor: n(m.ri.sin_evaluar), color: '#f59e0b', filtro: 'en_estudio' }]} /><GraficoTorta filtrable {...filtroPara('citaEstado')} titulo="Estado de las citas" subtitulo="Agenda endocrinológica registrada" segmentos={[{ etiqueta: 'Pendientes', valor: n(m.citas.pendientes), color: '#fb923c', filtro: 'pendiente' }, { etiqueta: 'Atendidas', valor: n(m.citas.atendidas), color: '#22c55e', filtro: 'atendida' }, { etiqueta: 'Canceladas o reprogramadas', valor: n(m.citas.canceladas), color: '#f59e0b', filtro: 'cancelada' }]} /></section>

            <section className="grid gap-5 xl:grid-cols-3"><GraficoTorta filtrable {...filtroPara('fenotipoPmos')} titulo="Fenotipos SOMP" subtitulo="Clasificación de las valoraciones disponibles" segmentos={[{ etiqueta: 'Fenotipo A', valor: n(m.pmos.fenotipos.A), color: '#f97316', filtro: 'a' }, { etiqueta: 'Fenotipo B', valor: n(m.pmos.fenotipos.B), color: '#fb923c', filtro: 'b' }, { etiqueta: 'Fenotipo C', valor: n(m.pmos.fenotipos.C), color: '#f59e0b', filtro: 'c' }, { etiqueta: 'Fenotipo D', valor: n(m.pmos.fenotipos.D), color: '#22c55e', filtro: 'd' }, { etiqueta: 'Sin clasificar', valor: n(m.pmos.fenotipos.no_clasificado), color: '#94a3b8', filtro: 'no_clasificado' }]} /><GraficoTorta filtrable {...filtroPara('gradoRi')} titulo="Grado de resistencia" subtitulo="Clasificación en las valoraciones RI" segmentos={[{ etiqueta: 'Leve', valor: n(m.ri.grados.leve), color: '#fb923c', filtro: 'leve' }, { etiqueta: 'Moderada', valor: n(m.ri.grados.moderada), color: '#f59e0b', filtro: 'moderada' }, { etiqueta: 'Severa', valor: n(m.ri.grados.severa), color: '#ef4444', filtro: 'severa' }, { etiqueta: 'No evaluada', valor: n(m.ri.grados.no_evaluada), color: '#94a3b8', filtro: 'no_evaluada' }]} /><PanelMetrica icon={ClipboardCheck} titulo="Validaciones que requieren revisión" subtitulo="Propuestas generadas por el sistema experto" tono="orange"><div className="grid gap-3 sm:grid-cols-3"><DatoMetrica titulo="SOMP pendientes" valor={n(m.pmos.pendiente_validacion)} detalle="Propuestas por confirmar o ajustar" alerta /><DatoMetrica titulo="RI pendientes" valor={n(m.ri.pendiente_validacion)} detalle="Propuestas por confirmar o ajustar" alerta /><DatoMetrica titulo="Citas de hoy" valor={n(m.citas.hoy)} detalle="Agenda endocrinológica del día" /></div></PanelMetrica></section>

            <ListadoPacientesClinicos pacientes={pacientesClinicos} filtrosGraficas={filtrosGraficas} onLimpiarGraficas={() => setFiltrosGraficas(filtrosIniciales)} />
        </main>
    </AuthenticatedLayout>;
}
