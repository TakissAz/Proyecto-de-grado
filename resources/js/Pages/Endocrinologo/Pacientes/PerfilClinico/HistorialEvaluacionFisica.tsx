import { useMemo, useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Activity, Calendar, TrendingUp, FileDown, Scale, Ruler, HeartPulse } from 'lucide-react';
import { Badge } from '@/Components/ui/badge';
import AvatarPaciente from '@/Components/ui/avatar-paciente';
import clsx from 'clsx';
import type { PageProps } from '@/types';
import type { EvaluacionFisicaData } from './tipos';

interface RegistroHistorial extends EvaluacionFisicaData {
    estado?: string;
    fecha_control?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
}

interface Props extends PageProps {
    paciente: { id_paciente: number; nombre_completo: string; ci: string; avatar_url?: string | null };
    registros: RegistroHistorial[];
}

export default function HistorialEvaluacionFisica({ paciente, registros }: Props) {
    const id = paciente.id_paciente;
    const [pagina, setPagina] = useState(1);
    const [signo, setSigno] = useState('');
    const [imc, setImc] = useState('');
    const [desde, setDesde] = useState('');
    const [hasta, setHasta] = useState('');
    const porPagina = 10;

    const registrosFiltrados = useMemo(() => {
        return registros.filter((r) => {
            if (signo && !(r as unknown as Record<string, boolean>)[signo]) return false;
            if (imc) {
                const v = r.imc ?? null;
                if (v === null) return false;
                if (imc === 'normal' && v >= 25) return false;
                if (imc === 'sobrepeso' && (v < 25 || v >= 30)) return false;
                if (imc === 'obesidad' && v < 30) return false;
            }
            const fecha = (r.fecha_control ?? r.created_at ?? '').slice(0, 10);
            if (desde && fecha < desde) return false;
            if (hasta && fecha > hasta) return false;
            return true;
        });
    }, [registros, signo, imc, desde, hasta]);

    const totalPaginas = Math.ceil(registrosFiltrados.length / porPagina);
    const registrosPaginados = registrosFiltrados.slice((pagina - 1) * porPagina, pagina * porPagina);

    const urlPdf = useMemo(() => {
        const params = new URLSearchParams();
        if (signo) params.set('signo', signo);
        if (imc) params.set('imc', imc);
        if (desde) params.set('desde', desde);
        if (hasta) params.set('hasta', hasta);
        const qs = params.toString();
        return `/endocrinologo/pacientes/${id}/evaluacion-fisica/reporte-pdf${qs ? `?${qs}` : ''}`;
    }, [id, signo, imc, desde, hasta]);

    const hayFiltros = signo || imc || desde || hasta;
    const limpiar = () => { setSigno(''); setImc(''); setDesde(''); setHasta(''); setPagina(1); };
    const actual = registros[0];
    const anterior = registros[1];
    const cambio = (campo: 'peso' | 'imc' | 'circunferencia_cintura') => actual?.[campo] != null && anterior?.[campo] != null
        ? Number((actual[campo]! - anterior[campo]!).toFixed(2)) : null;

    return (
        <AuthenticatedLayout title="Historial evaluación física">
            <Head title={`Historial evaluación física: ${paciente.nombre_completo}`} />

            <div className="space-y-5">
                {/* Cabecera */}
                <div className="card-elevated overflow-hidden">
                    <div className="relative h-20 bg-gradient-to-r from-brand-green/10 via-brand-green/5 to-transparent dark:from-brand-green/[0.08] dark:via-brand-green/[0.03] dark:to-transparent">
                        <div className="absolute -right-10 -top-10 h-32 w-32 rounded-full bg-brand-green/[0.06]" />
                        <Link href={`/endocrinologo/pacientes/${id}/perfil-clinico`} className="absolute left-5 top-5 flex items-center gap-1.5 rounded-lg bg-white/80 px-3 py-1.5 text-[11px] font-semibold text-ink backdrop-blur-sm transition-colors hover:bg-white dark:bg-black/40 dark:text-ink-dark dark:hover:bg-black/60">
                            <ArrowLeft size={12} strokeWidth={1.8} /> Perfil clínico
                        </Link>
                    </div>
                    <div className="px-5 pb-5 -mt-7">
                        <div className="flex items-end gap-4">
                            <div className="rounded-full border-[3px] border-surface-card shadow-md dark:border-surface-card-dark">
                                <AvatarPaciente nombre={paciente.nombre_completo} avatarUrl={paciente.avatar_url} size="lg" />
                            </div>
                            <div className="flex-1 pb-1">
                                <h1 className="text-[18px] font-bold text-ink dark:text-ink-dark leading-tight">{paciente.nombre_completo}</h1>
                                <p className="text-[12px] text-ink-muted dark:text-ink-muted-dark mt-0.5">CI: {paciente.ci}</p>
                            </div>
                            <div className="pb-1">
                                <div className="flex items-center gap-1.5 rounded-lg bg-brand-green/10 px-3 py-1.5 dark:bg-brand-green/[0.08]">
                                    <Calendar size={12} strokeWidth={1.8} className="text-brand-green-dark dark:text-brand-green" />
                                    <span className="text-[11px] font-semibold text-brand-green-dark dark:text-brand-green">{registros.length} registro{registros.length !== 1 ? 's' : ''}</span>
                                </div>
                            </div>
                        </div>
                        <div className="mt-3 pt-3 border-t border-surface-border dark:border-surface-border-dark">
                            <p className="text-[11.5px] text-ink-muted dark:text-ink-muted-dark">Historial de evaluaciones físicas endocrinas. Seguimiento de medidas antropométricas y signos clínicos.</p>
                        </div>
                    </div>
                </div>

                {actual && (
                    <section className="card-elevated overflow-hidden">
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-surface-border px-5 py-4 dark:border-surface-border-dark">
                            <div><p className="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.12em] text-brand-green-dark dark:text-brand-green"><TrendingUp size={12} /> Último control</p><h2 className="mt-1 text-[15px] font-bold text-ink dark:text-ink-dark">Panorama antropométrico actual</h2><p className="mt-0.5 text-[10.5px] text-ink-muted dark:text-ink-muted-dark">Los cambios se comparan con el control anterior cuando existe.</p></div>
                            <span className="rounded-lg bg-brand-green/10 px-3 py-2 text-[10.5px] font-semibold text-brand-green-dark dark:text-brand-green">{actual.fecha_control ?? actual.created_at ?? 'Sin fecha'}</span>
                        </div>
                        <div className="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4">
                            <MetricaActual icono={<Scale size={15} />} etiqueta="Peso" valor={actual.peso != null ? `${actual.peso} kg` : '—'} cambio={cambio('peso')} unidad="kg" tono="green" />
                            <MetricaActual icono={<Activity size={15} />} etiqueta="IMC" valor={actual.imc != null ? String(actual.imc) : '—'} cambio={cambio('imc')} tono={actual.imc != null && actual.imc >= 30 ? 'red' : actual.imc != null && actual.imc >= 25 ? 'orange' : 'green'} />
                            <MetricaActual icono={<Ruler size={15} />} etiqueta="Cintura" valor={actual.circunferencia_cintura != null ? `${actual.circunferencia_cintura} cm` : '—'} cambio={cambio('circunferencia_cintura')} unidad="cm" tono={actual.circunferencia_cintura != null && actual.circunferencia_cintura >= 80 ? 'orange' : 'green'} />
                            <MetricaActual icono={<HeartPulse size={15} />} etiqueta="Presión arterial" valor={actual.presion_sistolica && actual.presion_diastolica ? `${actual.presion_sistolica}/${actual.presion_diastolica}` : '—'} detalle={actual.presion_sistolica != null && actual.presion_sistolica >= 130 ? 'Sistólica elevada' : 'Última medición registrada'} tono={actual.presion_sistolica != null && actual.presion_sistolica >= 130 ? 'red' : 'green'} />
                        </div>
                    </section>
                )}

                {/* Barra de filtros + PDF */}
                {registros.length > 0 && (
                    <div className="card-elevated p-4">
                        <div className="flex flex-wrap items-end gap-3">
                            <div className="flex-1 min-w-[150px]">
                                <label className="text-[10px] font-semibold uppercase tracking-wide text-ink-muted dark:text-ink-muted-dark mb-1 block">Signo clínico</label>
                                <select value={signo} onChange={(e) => { setSigno(e.target.value); setPagina(1); }}
                                    className="w-full rounded-lg border border-surface-border bg-[#FAF9F6] px-3 py-2 text-[12px] text-ink outline-none focus:border-brand-green/50 dark:border-surface-border-dark dark:bg-[#20232B] dark:text-ink-dark">
                                    <option value="">Todos</option>
                                    <option value="acantosis_nigricans">Acantosis nigricans</option>
                                    <option value="skin_tags">Acrocordones</option>
                                    <option value="hirsutismo_visible">Hirsutismo</option>
                                    <option value="acne_visible">Acné</option>
                                    <option value="alopecia_visible">Alopecia</option>
                                    <option value="galactorrea">Galactorrea</option>
                                </select>
                            </div>
                            <div className="flex-1 min-w-[130px]">
                                <label className="text-[10px] font-semibold uppercase tracking-wide text-ink-muted dark:text-ink-muted-dark mb-1 block">Rango IMC</label>
                                <select value={imc} onChange={(e) => { setImc(e.target.value); setPagina(1); }}
                                    className="w-full rounded-lg border border-surface-border bg-[#FAF9F6] px-3 py-2 text-[12px] text-ink outline-none focus:border-brand-green/50 dark:border-surface-border-dark dark:bg-[#20232B] dark:text-ink-dark">
                                    <option value="">Todos</option>
                                    <option value="normal">Normal (&lt;25)</option>
                                    <option value="sobrepeso">Sobrepeso (25–29.9)</option>
                                    <option value="obesidad">Obesidad (≥30)</option>
                                </select>
                            </div>
                            <div className="min-w-[120px]">
                                <label className="text-[10px] font-semibold uppercase tracking-wide text-ink-muted dark:text-ink-muted-dark mb-1 block">Desde</label>
                                <input type="date" value={desde} onChange={(e) => { setDesde(e.target.value); setPagina(1); }}
                                    className="w-full rounded-lg border border-surface-border bg-[#FAF9F6] px-3 py-2 text-[12px] text-ink outline-none focus:border-brand-green/50 dark:border-surface-border-dark dark:bg-[#20232B] dark:text-ink-dark" />
                            </div>
                            <div className="min-w-[120px]">
                                <label className="text-[10px] font-semibold uppercase tracking-wide text-ink-muted dark:text-ink-muted-dark mb-1 block">Hasta</label>
                                <input type="date" value={hasta} onChange={(e) => { setHasta(e.target.value); setPagina(1); }}
                                    className="w-full rounded-lg border border-surface-border bg-[#FAF9F6] px-3 py-2 text-[12px] text-ink outline-none focus:border-brand-green/50 dark:border-surface-border-dark dark:bg-[#20232B] dark:text-ink-dark" />
                            </div>
                            {hayFiltros && (
                                <button type="button" onClick={limpiar} className="rounded-lg px-3 py-2 text-[11px] font-semibold text-ink-muted hover:bg-black/[0.03] dark:text-ink-muted-dark dark:hover:bg-white/[0.04]">
                                    Limpiar
                                </button>
                            )}
                            <a href={urlPdf} target="_blank" rel="noreferrer"
                                className="inline-flex items-center gap-1.5 rounded-lg bg-brand-green/15 px-4 py-2 text-[11.5px] font-semibold text-brand-green-dark hover:bg-brand-green/25 dark:text-brand-green transition-colors">
                                <FileDown size={14} strokeWidth={1.8} /> Descargar PDF
                            </a>
                        </div>
                        {hayFiltros && (
                            <p className="mt-2.5 text-[10.5px] text-ink-muted dark:text-ink-muted-dark">
                                {registrosFiltrados.length} de {registros.length} registros coinciden con los filtros.
                            </p>
                        )}
                    </div>
                )}

                {registros.length === 0 ? (
                    <div className="card-elevated flex flex-col items-center gap-2 px-5 py-14 text-center">
                        <Activity size={28} strokeWidth={1.2} className="text-ink-muted/40 dark:text-ink-muted-dark/40" />
                        <p className="text-[13px] text-ink-muted dark:text-ink-muted-dark">No existen registros</p>
                        <p className="text-[11px] text-ink-muted/60 dark:text-ink-muted-dark/60">Aún no se ha registrado evaluación física para esta paciente</p>
                    </div>
                ) : (
                    <div className={clsx('grid grid-cols-1 gap-4', registros.length >= 2 && 'lg:grid-cols-[1fr_420px]')}>
                        {/* Listado principal */}
                        <div className="space-y-3">
                            <div className="flex items-center justify-between mb-1">
                                <p className="text-[12px] font-semibold text-ink dark:text-ink-dark">Registros cronológicos</p>
                                <p className="text-[10.5px] text-ink-muted dark:text-ink-muted-dark">Mostrando {registrosPaginados.length} de {registrosFiltrados.length}</p>
                            </div>

                            {registrosFiltrados.length === 0 ? (
                                <div className="card-elevated px-5 py-10 text-center">
                                    <p className="text-[12px] text-ink-muted dark:text-ink-muted-dark">Ningún registro coincide con los filtros.</p>
                                </div>
                            ) : registrosPaginados.map((r, idx) => (
                                <RegistroCard key={r.id_evaluacion_fisica} registro={r} numero={registrosFiltrados.length - ((pagina - 1) * porPagina + idx)} />
                            ))}

                            {totalPaginas > 1 && (
                                <div className="flex items-center justify-center gap-1 pt-2">
                                    {Array.from({ length: totalPaginas }, (_, i) => (
                                        <button key={i} type="button" onClick={() => setPagina(i + 1)} className={clsx('flex h-7 w-7 items-center justify-center rounded-lg text-[11px] font-semibold transition-colors', pagina === i + 1 ? 'bg-brand-green text-white' : 'text-ink-muted hover:bg-[#F5F3EE] dark:text-ink-muted-dark dark:hover:bg-white/[0.04]')}>
                                            {i + 1}
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>

                        {/* Panel lateral: Gráficos */}
                        {registros.length >= 2 && (
                            <aside className="lg:sticky lg:top-20 lg:self-start">
                                <GraficoEvolucionFisica registros={registros} />
                            </aside>
                        )}
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}


/* ═══ Card de registro ═══ */

function RegistroCard({ registro: r, numero }: { registro: RegistroHistorial; numero: number }) {
    const hallazgos = [
        r.acantosis_nigricans && 'Acantosis',
        r.skin_tags && 'Acrocordones',
        r.hirsutismo_visible && 'Hirsutismo',
        r.acne_visible && 'Acné',
        r.alopecia_visible && 'Alopecia',
        r.galactorrea && 'Galactorrea',
    ].filter(Boolean) as string[];

    return (
        <div className="card-elevated overflow-hidden">
            <div className="flex items-center justify-between px-4 py-2.5 border-b border-surface-border dark:border-surface-border-dark">
                <div className="flex items-center gap-2">
                    <div className="flex h-6 w-6 items-center justify-center rounded-md bg-brand-green/10 text-[9px] font-bold text-brand-green-dark dark:text-brand-green">
                        {numero}
                    </div>
                    <p className="text-[11.5px] font-semibold text-ink dark:text-ink-dark">Evaluación #{numero}</p>
                    <span className="text-[10px] text-ink-muted dark:text-ink-muted-dark">{r.fecha_control ?? r.created_at ?? ''}</span>
                </div>
                {r.imc != null && (
                    <Badge color={r.imc >= 30 ? 'red' : r.imc >= 25 ? 'orange' : 'green'}>
                        IMC {r.imc}
                    </Badge>
                )}
            </div>

            <div className="grid gap-3 px-4 py-3 lg:grid-cols-[1fr_250px]">
                <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <DatoCompacto label="Peso" valor={r.peso != null ? `${r.peso} kg` : '—'} />
                    <DatoCompacto label="Talla" valor={r.talla != null ? `${r.talla} m` : '—'} />
                    <DatoCompacto label="IMC" valor={r.imc != null ? `${r.imc}` : '—'} detalle={r.imc != null ? (r.imc >= 30 ? 'Obesidad' : r.imc >= 25 ? 'Sobrepeso' : 'Rango esperado') : undefined} color={r.imc != null && r.imc >= 30 ? 'text-red-400' : r.imc != null && r.imc >= 25 ? 'text-brand-orange' : 'text-ink dark:text-ink-dark'} />
                    <DatoCompacto label="Cintura" valor={r.circunferencia_cintura != null ? `${r.circunferencia_cintura} cm` : '—'} color={r.circunferencia_cintura != null && r.circunferencia_cintura >= 80 ? 'text-brand-orange' : 'text-ink dark:text-ink-dark'} />
                    <DatoCompacto label="PA" valor={r.presion_sistolica && r.presion_diastolica ? `${r.presion_sistolica}/${r.presion_diastolica}` : '—'} color={r.presion_sistolica != null && r.presion_sistolica >= 130 ? 'text-category-fruits' : 'text-ink dark:text-ink-dark'} />
                    <DatoCompacto label="ICC" valor={r.indice_cintura_cadera != null ? `${r.indice_cintura_cadera}` : '—'} color={r.indice_cintura_cadera != null && r.indice_cintura_cadera >= 0.85 ? 'text-brand-orange' : 'text-ink dark:text-ink-dark'} />
                </div>

                <div className="rounded-xl border border-orange-500/15 bg-orange-500/[0.035] p-3">
                    <p className="mb-2 text-[9px] font-bold uppercase tracking-wider text-ink-muted dark:text-ink-muted-dark">Signos clínicos</p>
                    <div className="flex min-h-6 flex-wrap gap-1">{hallazgos.length ? hallazgos.map((h) => <Badge key={h} color="orange">{h}</Badge>) : <span className="text-[10.5px] italic text-ink-muted dark:text-ink-muted-dark">Sin signos registrados</span>}</div>
                </div>
            </div>

            {r.observaciones && (
                <div className="px-4 pb-2.5">
                    <div className="rounded-md bg-black/[0.02] px-2.5 py-1.5 dark:bg-white/[0.02]">
                        <p className="text-[10.5px] text-ink-muted dark:text-ink-muted-dark">{r.observaciones}</p>
                    </div>
                </div>
            )}
        </div>
    );
}

/* ═══ Gráficos de evolución ═══ */

function GraficoEvolucionFisica({ registros }: { registros: RegistroHistorial[] }) {
    const ordenados = [...registros].reverse();
    const pesos = ordenados.map(r => r.peso ?? null);
    const imcs = ordenados.map(r => r.imc ?? null);
    const cinturas = ordenados.map(r => r.circunferencia_cintura ?? null);
    const fechas = ordenados.map(r => r.fecha_control ?? r.created_at ?? '—');

    const tienePeso = pesos.some(v => v !== null);
    const tieneIMC = imcs.some(v => v !== null);
    const tieneCintura = cinturas.some(v => v !== null);

    return (
        <div className="card-elevated p-5 space-y-5">
            <p className="flex items-center gap-2 text-[13px] font-bold text-ink dark:text-ink-dark">
                <TrendingUp size={15} strokeWidth={1.8} className="text-brand-green-dark dark:text-brand-green" />
                Evolución antropométrica
            </p>

            {tienePeso && <GraficoLinea label="Peso" descripcion="Tendencia de las mediciones registradas en cada control." unidad="kg" valores={pesos} fechas={fechas} rangoMin={50} rangoMax={75} colorLinea="#4CAF50" colorPunto="#2E7D32" />}
            {tieneIMC && <GraficoLinea label="IMC" descripcion="Relacion entre peso y talla calculada para cada control." unidad="" valores={imcs} fechas={fechas} rangoMin={18.5} rangoMax={25} colorLinea="#FF9800" colorPunto="#E65100" />}
            {tieneCintura && <GraficoLinea label="Cintura" descripcion="Medida abdominal comparada a traves de los controles." unidad="cm" valores={cinturas} fechas={fechas} rangoMin={60} rangoMax={80} colorLinea="#9C27B0" colorPunto="#6A1B9A" />}
        </div>
    );
}

function GraficoLinea({ label, descripcion, unidad, valores, fechas, rangoMin, rangoMax, colorLinea, colorPunto }: {
    label: string; descripcion: string; unidad: string; valores: (number | null)[]; fechas: string[];
    rangoMin: number; rangoMax: number; colorLinea: string; colorPunto: string;
}) {
    const valoresValidos = valores.map((v, i) => v !== null ? { valor: v, idx: i } : null).filter(Boolean) as { valor: number; idx: number }[];
    if (valoresValidos.length < 2) return null;

    const maxVal = Math.max(...valoresValidos.map(v => v.valor), rangoMax) * 1.1;
    const minVal = Math.min(...valoresValidos.map(v => v.valor), rangoMin) * 0.9;
    const rango = maxVal - minVal || 1;

    const W = 380; const H = 140;
    const padL = 35; const padR = 15; const padT = 20; const padB = 25;
    const chartW = W - padL - padR; const chartH = H - padT - padB;

    const puntos = valoresValidos.map((v, i) => ({
        x: padL + (i / (valoresValidos.length - 1)) * chartW,
        y: padT + chartH - ((v.valor - minVal) / rango) * chartH,
        valor: v.valor, fecha: fechas[v.idx],
    }));

    const polyline = puntos.map(p => `${p.x},${p.y}`).join(' ');
    const yUmbral = padT + chartH - ((rangoMax - minVal) / rango) * chartH;
    const yMinimo = padT + chartH - ((rangoMin - minVal) / rango) * chartH;
    const primero = puntos[0];
    const ultimo = puntos[puntos.length - 1];
    const cambioAcumulado = ultimo.valor - primero.valor;
    const dentroRango = ultimo.valor >= rangoMin && ultimo.valor <= rangoMax;
    const formatearFecha = (valor: string) => {
        const fecha = new Date(`${valor.slice(0, 10)}T12:00:00`);
        return Number.isNaN(fecha.getTime()) ? valor.slice(0, 10) : fecha.toLocaleDateString('es-BO', { day: '2-digit', month: 'short' });
    };

    return (
        <div className="group/chart cursor-pointer transition-all hover:scale-[1.02]">
            <div className="flex items-center justify-between mb-1.5">
                <div><p className="text-[10.5px] font-semibold text-ink dark:text-ink-dark">{label} {unidad && `(${unidad})`}</p><p className="mt-0.5 text-[9px] text-ink-muted dark:text-ink-muted-dark">{descripcion}</p></div>
                <p className="text-[9px] rounded bg-brand-green/10 px-1.5 py-0.5 text-brand-green-dark dark:bg-brand-green/5 dark:text-brand-green font-medium">Rango visual: {rangoMin}-{rangoMax}</p>
            </div>
            <div className="rounded-xl border border-surface-border bg-[#FDFCFA] p-2.5 transition-all group-hover/chart:border-brand-green/40 group-hover/chart:shadow-lg group-hover/chart:shadow-brand-green/5 dark:border-surface-border-dark dark:bg-[#1A1D24] dark:group-hover/chart:border-brand-green/30">
                <svg viewBox={`0 0 ${W} ${H}`} className="w-full h-[130px]">
                    <line x1={padL} y1={yUmbral} x2={W - padR} y2={yUmbral} stroke={colorLinea} strokeWidth="0.5" strokeDasharray="4,3" opacity="0.4" />
                    <line x1={padL} y1={yMinimo} x2={W - padR} y2={yMinimo} stroke={colorLinea} strokeWidth="0.5" strokeDasharray="4,3" opacity="0.4" />
                    <rect x={padL} y={padT} width={chartW} height={yUmbral - padT} fill={colorLinea} opacity="0.04" rx="3" />
                    <polyline points={polyline} fill="none" stroke={colorLinea} strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" />
                    {puntos.map((p, i) => (
                        <g key={i}>
                            <line x1={p.x} y1={p.y} x2={p.x} y2={padT + chartH} stroke={colorLinea} strokeWidth="0.4" opacity="0.15" strokeDasharray="2,2" />
                            <circle cx={p.x} cy={p.y} r="4" fill={colorPunto} stroke="white" strokeWidth="1.5" />
                            <text x={p.x} y={p.y - 8} textAnchor="middle" fontSize="8" fontWeight="700" fill={p.valor > rangoMax ? '#E65100' : colorPunto}>{p.valor}</text>
                            <text x={p.x} y={H - 4} textAnchor="middle" fontSize="7" className="fill-ink-muted dark:fill-ink-muted-dark" fontWeight="500">{formatearFecha(p.fecha ?? '')}</text>
                        </g>
                    ))}
                </svg>
                <div className="mt-2 grid grid-cols-2 gap-2 border-t border-surface-border pt-2 dark:border-surface-border-dark">
                    <div><p className="text-[8px] font-semibold uppercase tracking-wide text-ink-muted dark:text-ink-muted-dark">Ultimo control</p><p className={clsx('mt-0.5 text-[11px] font-bold', dentroRango ? 'text-brand-green-dark dark:text-brand-green' : 'text-brand-orange')}>{ultimo.valor} {unidad}</p></div>
                    <div className="text-right"><p className="text-[8px] font-semibold uppercase tracking-wide text-ink-muted dark:text-ink-muted-dark">Cambio acumulado</p><p className={clsx('mt-0.5 text-[11px] font-bold', cambioAcumulado === 0 ? 'text-ink dark:text-ink-dark' : cambioAcumulado > 0 ? 'text-brand-orange' : 'text-brand-green-dark dark:text-brand-green')}>{cambioAcumulado > 0 ? '+' : ''}{cambioAcumulado.toFixed(2)} {unidad}</p></div>
                </div>
                <p className={clsx('mt-2 rounded-lg px-2 py-1.5 text-[9px] leading-relaxed', dentroRango ? 'bg-brand-green/10 text-brand-green-dark dark:bg-brand-green/5 dark:text-brand-green' : 'bg-brand-orange/10 text-brand-orange-dark dark:bg-brand-orange/5 dark:text-brand-orange')}>
                    {dentroRango ? `El ultimo valor esta dentro del rango visual configurado (${rangoMin}-${rangoMax} ${unidad}).` : `El ultimo valor se encuentra fuera del rango visual configurado (${rangoMin}-${rangoMax} ${unidad}).`}
                </p>
                <div className="mt-2 flex items-center justify-between px-1">
                    <span className="text-[9px] text-ink-muted dark:text-ink-muted-dark">Último:</span>
                    <span className={clsx('text-[11px] font-bold', valoresValidos[valoresValidos.length - 1].valor > rangoMax ? 'text-brand-orange' : 'text-brand-green-dark dark:text-brand-green')}>
                        {valoresValidos[valoresValidos.length - 1].valor} {unidad}
                    </span>
                </div>
            </div>
        </div>
    );
}

function MetricaActual({ icono, etiqueta, valor, cambio, unidad = '', detalle, tono }: { icono: React.ReactNode; etiqueta: string; valor: string; cambio?: number | null; unidad?: string; detalle?: string; tono: 'green' | 'orange' | 'red' }) {
    const tonos = { green: 'border-green-500/20 bg-green-500/[0.055] text-green-500', orange: 'border-orange-500/20 bg-orange-500/[0.055] text-orange-400', red: 'border-red-500/20 bg-red-500/[0.055] text-red-400' }[tono];
    return <div className={clsx('rounded-xl border p-3', tonos)}><div className="flex items-center justify-between"><span className="rounded-lg bg-black/5 p-1.5 dark:bg-white/5">{icono}</span>{cambio != null && <span className="text-[9px] font-bold">{cambio > 0 ? '+' : ''}{cambio} {unidad}</span>}</div><p className="mt-2 text-[9px] font-bold uppercase tracking-wider text-ink-muted dark:text-ink-muted-dark">{etiqueta}</p><p className="mt-0.5 text-[17px] font-black text-ink dark:text-ink-dark">{valor}</p><p className="mt-1 text-[9px] text-ink-muted dark:text-ink-muted-dark">{detalle ?? (cambio == null ? 'Sin comparación previa' : 'vs. control anterior')}</p></div>;
}

function DatoCompacto({ label, valor, color, detalle }: { label: string; valor: string; color?: string; detalle?: string }) {
    return (
        <div className="rounded-lg bg-black/[0.02] px-3 py-2 dark:bg-white/[0.03]">
            <p className="text-[9px] font-semibold uppercase tracking-wider text-ink-muted dark:text-ink-muted-dark mb-0.5">{label}</p>
            <p className={clsx('text-[12.5px] font-bold', color ?? 'text-ink dark:text-ink-dark')}>{valor}</p>
            {detalle && <p className="mt-0.5 text-[9px] text-ink-muted dark:text-ink-muted-dark">{detalle}</p>}
        </div>
    );
}
