import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import AvatarPaciente from '@/Components/ui/avatar-paciente';
import EstadoPill from '@/Components/ui/estado-pill';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Clock3, FileDown, FileText, History, Stethoscope, UserRound } from 'lucide-react';

type Cambio = { campo: string; antes: string; despues: string };
type Movimiento = { evento: string; fecha: string | null; responsable: string; campos: Cambio[] };
type Version = {
    id: number;
    version: number;
    fecha_diagnostico: string | null;
    registrado_el: string | null;
    actualizado_el: string | null;
    responsable: string;
    confirmado: boolean;
    resultado: string | null;
    resumen: string;
    cambios: Movimiento[];
};

interface Props {
    paciente: { id_paciente: number; nombre_completo: string; ci: string | null; avatar_url: string | null };
    pmos: Version[];
    resistencia_insulina: Version[];
}

export default function HistorialDiagnosticos({ paciente, pmos, resistencia_insulina }: Props) {
    const id = paciente.id_paciente;

    return <AuthenticatedLayout title="Historial de diagnósticos">
        <Head title={`Historial diagnóstico · ${paciente.nombre_completo}`} />
        <div className="mx-auto max-w-7xl space-y-5">
            <div className="card-elevated p-5">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex items-start gap-3.5">
                        <AvatarPaciente nombre={paciente.nombre_completo} avatarUrl={paciente.avatar_url} size="lg" />
                        <div>
                            <Link href={`/endocrinologo/pacientes/${id}/perfil-clinico#diagnostico`} className="mb-2 inline-flex items-center gap-1.5 text-[11px] font-semibold text-ink-muted transition-colors hover:text-ink dark:text-ink-muted-dark dark:hover:text-ink-dark"><ArrowLeft size={13} />Volver al perfil clínico</Link>
                            <h1 className="text-[19px] font-bold text-ink dark:text-ink-dark">Historial de diagnósticos</h1>
                            <p className="mt-1 text-[12px] text-ink-muted dark:text-ink-muted-dark">{paciente.nombre_completo} · CI: {paciente.ci ?? 'Sin CI registrado'}</p>
                            <div className="mt-2"><EstadoPill activo textoActivo="Expediente endocrinológico" textoInactivo="" /></div>
                        </div>
                    </div>
                    <p className="max-w-xs text-right text-[11px] text-ink-muted dark:text-ink-muted-dark">Cada versión tiene su propio reporte PDF, con los datos clínicos vigentes al momento de ese diagnóstico.</p>
                </div>
            </div>

            <div className="grid gap-5 xl:grid-cols-2">
                <BloqueHistorial tipo="PMOS" descripcion="Versiones, correcciones y evidencia clínica de los criterios de Rotterdam." icono={<Stethoscope size={17} />} color="green" registros={pmos} rutaReporte={`/endocrinologo/pacientes/${id}/diagnostico/pmos`} />
                <BloqueHistorial tipo="Resistencia a la insulina" descripcion="Versiones, cambios metabólicos y decisiones clínicas registradas." icono={<FileText size={17} />} color="orange" registros={resistencia_insulina} rutaReporte={`/endocrinologo/pacientes/${id}/diagnostico/resistencia-insulina`} />
            </div>
        </div>
    </AuthenticatedLayout>;
}

function BloqueHistorial({ tipo, descripcion, icono, color, registros, rutaReporte }: { tipo: string; descripcion: string; icono: React.ReactNode; color: 'green' | 'orange'; registros: Version[]; rutaReporte: string }) {
    const estilos = color === 'green'
        ? { icono: 'bg-brand-green/12 text-brand-green-dark dark:text-brand-green', chip: 'bg-brand-green/12 text-brand-green-dark dark:text-brand-green' }
        : { icono: 'bg-brand-orange/12 text-brand-orange', chip: 'bg-brand-orange/12 text-brand-orange' };

    return <section className="card-elevated overflow-hidden">
        <div className="flex items-start justify-between gap-3 border-b border-surface-border px-5 py-4 dark:border-surface-border-dark">
            <div className="flex items-start gap-3"><div className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ${estilos.icono}`}>{icono}</div><div><h2 className="text-[14px] font-bold text-ink dark:text-ink-dark">{tipo}</h2><p className="mt-0.5 text-[10.5px] text-ink-muted dark:text-ink-muted-dark">{descripcion}</p></div></div>
            <span className={`rounded-lg px-2.5 py-1 text-[10px] font-bold ${estilos.chip}`}>{registros.length} {registros.length === 1 ? 'versión' : 'versiones'}</span>
        </div>

        {registros.length === 0 ? <Vacio /> : <div className="divide-y divide-surface-border dark:divide-surface-border-dark">{registros.map(registro => <VersionDiagnostico key={registro.id} registro={registro} color={color} reporteUrl={`${rutaReporte}/${registro.id}/reporte-pdf`} />)}</div>}
    </section>;
}

function VersionDiagnostico({ registro, color, reporteUrl }: { registro: Version; color: 'green' | 'orange'; reporteUrl: string }) {
    const tono = color === 'green' ? 'text-brand-green-dark dark:text-brand-green' : 'text-brand-orange';
    const fondo = color === 'green' ? 'bg-brand-green/10' : 'bg-brand-orange/10';

    return <article className="p-5">
        <div className="flex flex-wrap items-start justify-between gap-3">
            <div><div className="flex flex-wrap items-center gap-2"><span className={`rounded-lg px-2 py-1 text-[10px] font-bold ${fondo} ${tono}`}>Versión {registro.version}</span><span className={`text-[11px] font-bold ${tono}`}>{textoResultado(registro.resultado)}</span></div><p className="mt-2 text-[11px] text-ink-muted dark:text-ink-muted-dark">Diagnóstico: {fechaBolivia(registro.fecha_diagnostico, false)} · {registro.resumen}</p></div>
            <div className="flex items-center gap-2"><span className={`rounded-lg px-2.5 py-1 text-[10px] font-bold ${registro.confirmado ? 'bg-brand-green/12 text-brand-green-dark dark:text-brand-green' : 'bg-brand-orange/12 text-brand-orange'}`}>{registro.confirmado ? 'Confirmado' : 'No confirmado'}</span><a href={reporteUrl} target="_blank" rel="noreferrer" className={`inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[10px] font-bold transition-colors ${color === 'green' ? 'border-brand-green/30 text-brand-green-dark hover:bg-brand-green/10 dark:text-brand-green' : 'border-brand-orange/30 text-brand-orange hover:bg-brand-orange/10'}`}><FileDown size={12} />Reporte</a></div>
        </div>
        <div className="mt-3 flex items-center gap-1.5 text-[10.5px] text-ink-muted dark:text-ink-muted-dark"><UserRound size={12} /><span>Registrado por <b className="font-semibold text-ink dark:text-ink-dark">{registro.responsable}</b></span></div>

        <div className="mt-4 border-l border-surface-border pl-4 dark:border-surface-border-dark">
            {registro.cambios.length ? registro.cambios.map((movimiento, indice) => <div key={`${movimiento.fecha}-${indice}`} className="relative pb-4 last:pb-0"><span className={`absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full border-2 border-surface-card ${color === 'green' ? 'bg-brand-green' : 'bg-brand-orange'} dark:border-surface-card-dark`} /><div className="flex flex-wrap items-center justify-between gap-2"><p className="text-[11px] font-bold text-ink dark:text-ink-dark">{movimiento.evento}</p><span className="inline-flex items-center gap-1 text-[10px] text-ink-muted dark:text-ink-muted-dark"><Clock3 size={11} />{fechaBolivia(movimiento.fecha)}</span></div><p className="mt-0.5 text-[10px] text-ink-muted dark:text-ink-muted-dark">{movimiento.responsable}</p>{movimiento.campos.length > 0 ? <div className="mt-2 space-y-1.5">{movimiento.campos.map(cambio => <p key={cambio.campo} className="rounded-lg bg-black/[0.03] px-2.5 py-1.5 text-[10px] text-ink-muted dark:bg-white/[0.05] dark:text-ink-muted-dark"><b className="font-semibold text-ink dark:text-ink-dark">{cambio.campo}:</b> {cambio.antes} <span className="mx-1">→</span> {cambio.despues}</p>)}</div> : <p className="mt-1.5 text-[10px] text-ink-muted dark:text-ink-muted-dark">Registro inicial de esta versión.</p>}</div>) : <p className="text-[10.5px] text-ink-muted dark:text-ink-muted-dark">No existen modificaciones posteriores en esta versión.</p>}
        </div>
    </article>;
}

function Vacio() { return <div className="px-5 py-12 text-center"><History className="mx-auto text-ink-muted dark:text-ink-muted-dark" size={24} /><p className="mt-3 text-[12px] font-semibold text-ink dark:text-ink-dark">Sin versiones registradas</p><p className="mt-1 text-[10.5px] text-ink-muted dark:text-ink-muted-dark">Las versiones y sus modificaciones aparecerán aquí.</p></div>; }
function textoResultado(valor: string | null) { return valor ? valor.replaceAll('_', ' ') : 'Sin clasificación'; }
function fechaBolivia(fecha: string | null, conHora = true) { if (!fecha) return 'Sin fecha'; const valorSeguro = conHora ? fecha : `${fecha}T12:00:00`; return new Intl.DateTimeFormat('es-BO', { timeZone: 'America/La_Paz', day: '2-digit', month: 'short', year: 'numeric', ...(conHora ? { hour: '2-digit', minute: '2-digit' } : {}) }).format(new Date(valorSeguro)); }
