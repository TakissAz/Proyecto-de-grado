import { router } from '@inertiajs/react';
import { ChevronDown, Download, Edit, Heart, Plus } from 'lucide-react';
import { useState } from 'react';
import clsx from 'clsx';
import FormularioEditarDiagnosticoPmos from '@/Components/diagnosticos/FormularioEditarDiagnosticoPmos';
import BotonEjecutarSistemaExperto from '@/Components/sistema-experto/BotonEjecutarSistemaExperto';
import TrazabilidadExpertaCard from '@/Components/sistema-experto/TrazabilidadExpertaCard';
import ValidacionResultadoExperto from '@/Components/sistema-experto/ValidacionResultadoExperto';
import { Badge } from '@/Components/ui/badge';
import { Boton } from '@/Components/ui/boton';
import { PanelSugerenciaPmos } from './pmos/PanelSugerenciaPmos';
import { PanelConfirmacionPmos } from './pmos/PanelConfirmacionPmos';
import type { DiagnosticoPmosData, EvaluacionPmosData } from '../tipos';

interface Props {
    evaluacion: EvaluacionPmosData;
    diagnostico: DiagnosticoPmosData | null;
    idPaciente: number;
    onRegistrar: () => void;
    onNuevaVersion: () => void;
    onEditar: () => void;
}

export default function TarjetaDiagnosticoPmos({ evaluacion, diagnostico, idPaciente, onRegistrar, onNuevaVersion }: Props) {
    const [editandoClinico, setEditandoClinico] = useState(false);
    const [mostrarResultados, setMostrarResultados] = useState(false);
    const tieneAnalisis = Boolean(diagnostico && (diagnostico.generado_por_motor_experto === true || diagnostico.confianza_experta != null));
    const validacionResuelta = diagnostico ? ['aprobado', 'validado', 'rechazado'].includes(diagnostico.estado_validacion_experta ?? '') : false;
    const hayDatosClinicos = [
        evaluacion.id_historia_menstrual,
        evaluacion.id_historia_hiperandrogenica,
        evaluacion.id_perfil_androgenico,
        evaluacion.id_diferencial_endocrino,
        evaluacion.id_ecografia,
    ].some((id) => id != null);
    const cambiosPendientes = evaluacion.cambios_pendientes ?? [];
    const requiereNuevaVersion = Boolean(diagnostico && cambiosPendientes.length > 0);

    return (
        <div className="p-5 space-y-4">

            {/* ── Header ── */}
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-2.5">
                    <div className={clsx(
                        'flex h-8 w-8 items-center justify-center rounded-xl',
                        diagnostico?.diagnostico_confirmado ? 'bg-category-fruits/15' : 'bg-brand-green/15',
                    )}>
                        <Heart
                            size={15}
                            strokeWidth={1.8}
                            className={diagnostico?.diagnostico_confirmado ? 'text-category-fruits' : 'text-ink-muted/40 dark:text-ink-muted-dark/40'}
                        />
                    </div>
                    <div>
                        <div className="flex items-center gap-2">
                            <h3 className="text-[13px] font-bold text-ink dark:text-ink-dark">Diagnóstico PMOS</h3>
                            {diagnostico ? (
                                <Badge color={diagnostico.diagnostico_confirmado ? 'red' : 'gray'}>
                                    {diagnostico.diagnostico_confirmado ? 'Confirmado' : 'No confirmado'}
                                </Badge>
                            ) : (
                                <Badge color="gray">{hayDatosClinicos ? 'Pendiente' : 'Sin datos'}</Badge>
                            )}
                            {diagnostico && (diagnostico.total_versiones ?? 1) > 1 && (
                                <Badge color="purple">Versión {diagnostico.total_versiones}</Badge>
                            )}
                        </div>
                    </div>
                </div>

                {/* Acciones */}
                {diagnostico ? (
                    <div className="flex flex-wrap items-center gap-2">
                        <a
                            href={`/endocrinologo/pacientes/${idPaciente}/diagnostico/pmos/reporte-pdf`}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-1.5 rounded-lg border border-surface-border px-3 py-1.5 text-[11px] font-semibold text-ink-muted transition-colors hover:bg-black/[0.03] hover:text-ink dark:border-surface-border-dark dark:text-ink-muted-dark dark:hover:bg-white/[0.04] dark:hover:text-ink-dark"
                        >
                            <Download size={12} strokeWidth={1.8} /> Descargar PDF
                        </a>
                        <button
                            onClick={() => setEditandoClinico(true)}
                            className="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[11px] font-semibold text-brand-green-dark transition-colors hover:bg-brand-green/10 dark:text-brand-green dark:hover:bg-brand-green-dark/15"
                        >
                            <Edit size={12} strokeWidth={1.8} /> Editar valoración médica
                        </button>
                        {requiereNuevaVersion && <Boton variante="outline" tamano="sm" onClick={onNuevaVersion}>
                            <Plus size={13} strokeWidth={1.8} /> Nueva versión
                        </Boton>}
                    </div>
                ) : hayDatosClinicos ? (
                    <Boton variante="primary" tamano="sm" onClick={onRegistrar}>
                        <Plus size={13} strokeWidth={1.8} /> Registrar diagnóstico
                    </Boton>
                ) : null}
            </div>

            {/* La sugerencia actual solo se muestra antes de guardar una versión. */}
            {!diagnostico && (hayDatosClinicos ? <PanelSugerenciaPmos evaluacion={evaluacion} /> : (
                <EstadoSinDatos texto="Registra historia clínica, laboratorio o ecografía para habilitar la propuesta del sistema." />
            ))}

            {requiereNuevaVersion && <CambiosPendientes cambios={cambiosPendientes} onNuevaVersion={onNuevaVersion} />}

            {/* ── Panel de confirmación (diagnóstico registrado) ── */}
            {diagnostico && (
                <>
                    <div className="border-t border-surface-border dark:border-surface-border-dark" />
                    {requiereNuevaVersion && <AvisoVersionHistorica />}
                    <PanelConfirmacionPmos diagnostico={diagnostico} />

                    <div className="border-t border-surface-border dark:border-surface-border-dark" />

                    {/* ── Sistema experto ── */}
                    <div className="space-y-3">
                        {requiereNuevaVersion ? (
                            <BloqueoAnalisisActual onNuevaVersion={onNuevaVersion} />
                        ) : validacionResuelta ? (
                            <div className="flex items-center gap-2 rounded-xl border border-brand-green/20 bg-brand-green/5 px-4 py-2.5 dark:bg-brand-green/[0.06]">
                                <span className="text-[11.5px] text-ink dark:text-ink-dark">La valoración asistida ya fue revisada por el especialista.</span>
                            </div>
                        ) : !tieneAnalisis ? (
                            <BotonEjecutarSistemaExperto
                                url={`/endocrinologo/sistema-experto/pmos/${diagnostico.id_diagnostico_pmos}/ejecutar`}
                                label="Generar análisis clínico PMOS"
                                onSuccess={() => router.reload({ only: ['perfil'] })}
                            />
                        ) : null}

                        {tieneAnalisis && (
                            <button
                                type="button"
                                className="inline-flex items-center gap-2 rounded-lg border border-surface-border px-4 py-2 text-[12px] font-semibold text-ink transition-colors hover:bg-black/[0.03] dark:border-surface-border-dark dark:text-ink-dark dark:hover:bg-white/[0.04]"
                                onClick={() => setMostrarResultados((actual) => !actual)}
                            >
                                {mostrarResultados ? 'Ocultar resultados finales' : 'Ver resultados finales'}
                                <ChevronDown size={14} className={clsx('transition-transform', mostrarResultados && 'rotate-180')} />
                            </button>
                        )}

                        {tieneAnalisis && mostrarResultados && (
                            <div className="space-y-3 rounded-xl border border-surface-border p-4 dark:border-surface-border-dark">
                                <TrazabilidadExpertaCard trazabilidad={diagnostico} />
                                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-info/20 bg-info/[0.035] px-4 py-3 dark:bg-info/[0.05]">
                                    <div>
                                        <p className="text-[11.5px] font-semibold text-ink dark:text-ink-dark">Revisión profesional de la propuesta</p>
                                        <p className="mt-0.5 text-[10.5px] text-ink-muted dark:text-ink-muted-dark">
                                            Puede corregir la confirmación, fenotipo, severidad, riesgo, conclusión y recomendaciones antes o después de validarla.
                                        </p>
                                    </div>
                                    <Boton variante="ghost" tamano="sm" onClick={() => setEditandoClinico(true)}>
                                        <Edit size={13} strokeWidth={1.8} /> Ajustar propuesta experta
                                    </Boton>
                                </div>
                                <ValidacionResultadoExperto
                                    url={`/endocrinologo/sistema-experto/pmos/${diagnostico.id_diagnostico_pmos}/validar`}
                                    estadoActual={diagnostico.estado_validacion_experta}
                                    validadoPor={diagnostico.validado_por}
                                    fechaValidacion={diagnostico.fecha_validacion}
                                    observacionActual={diagnostico.observacion_validacion}
                                    onRejected={() => setEditandoClinico(true)}
                                    onSuccess={(data) => {
                                        const estado = (data as { estado_validacion_experta?: string } | undefined)?.estado_validacion_experta;
                                        if (estado !== 'rechazado') router.reload({ only: ['perfil'] });
                                    }}
                                />
                            </div>
                        )}
                    </div>
                </>
            )}

            {/* Modal de edición */}
            {diagnostico && (
                <FormularioEditarDiagnosticoPmos
                    abierto={editandoClinico}
                    diagnostico={diagnostico}
                    evaluacion={evaluacion}
                    onCerrar={() => setEditandoClinico(false)}
                    onSuccess={() => {
                        setEditandoClinico(false);
                        router.reload({ only: ['perfil'] });
                    }}
                />
            )}
        </div>
    );
}

function EstadoSinDatos({ texto }: { texto: string }) {
    return (
        <div className="rounded-xl border border-dashed border-surface-border px-4 py-5 text-center dark:border-surface-border-dark">
            <p className="text-[12px] font-semibold text-ink dark:text-ink-dark">Aún no hay datos para generar este diagnóstico</p>
            <p className="mt-1 text-[10.5px] text-ink-muted dark:text-ink-muted-dark">{texto}</p>
        </div>
    );
}

function CambiosPendientes({ cambios, onNuevaVersion }: { cambios: string[]; onNuevaVersion: () => void }) {
    return <div className="rounded-xl border border-brand-orange/25 bg-brand-orange/[0.05] p-4 dark:bg-brand-orange/[0.08]"><p className="text-[12px] font-semibold text-ink dark:text-ink-dark">Hay datos actuales sin incorporar al diagnóstico</p><p className="mt-0.5 text-[10.5px] text-ink-muted dark:text-ink-muted-dark">Se modificó: {cambios.join(' · ')}. La nueva versión tomará estos registros de la paciente.</p><Boton variante="outline" tamano="sm" className="mt-3" onClick={onNuevaVersion}><Plus size={13} strokeWidth={1.8} /> Generar nueva versión</Boton></div>;
}

function AvisoVersionHistorica() { return <div className="rounded-xl border border-info/20 bg-info/[0.04] px-4 py-3 text-[10.5px] text-ink-muted dark:text-ink-muted-dark"><b className="text-ink dark:text-ink-dark">Versión histórica:</b> los criterios mostrados abajo pertenecen al diagnóstico ya registrado. Los datos actuales se usarán al generar la nueva versión.</div>; }
function BloqueoAnalisisActual({ onNuevaVersion }: { onNuevaVersion: () => void }) { return <div className="rounded-xl border border-brand-orange/25 bg-brand-orange/[0.05] px-4 py-3"><p className="text-[11.5px] font-semibold text-ink dark:text-ink-dark">Primero actualiza la versión diagnóstica</p><p className="mt-1 text-[10.5px] text-ink-muted dark:text-ink-muted-dark">El sistema experto no analizará criterios antiguos cuando existen registros clínicos más recientes.</p><Boton variante="outline" tamano="sm" className="mt-3" onClick={onNuevaVersion}><Plus size={13} strokeWidth={1.8} /> Crear versión con datos actuales</Boton></div>; }
