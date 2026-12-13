import { useForm } from '@inertiajs/react';
import { CalendarDays, Save, Stethoscope, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Boton } from '@/Components/ui/boton';
import type { DiagnosticoPmosData, EvaluacionPmosData } from '../tipos';

interface Props {
    abierto: boolean;
    idPaciente: number;
    idConsulta: number | null;
    evaluacion: EvaluacionPmosData;
    existente?: DiagnosticoPmosData | null;
    onCerrar: () => void;
}

const campo = 'w-full rounded-xl border border-surface-border bg-[#FAF9F6] px-4 py-3 text-[13px] text-ink outline-none focus:border-brand-green/50 focus:ring-0 dark:border-surface-border-dark dark:bg-[#20232B] dark:text-ink-dark';

export default function FormularioDiagnosticoPmos({ abierto, idPaciente, idConsulta, evaluacion, existente, onCerrar }: Props) {
    const esEdicion = Boolean(existente);
    const hoy = new Date().toISOString().split('T')[0];
    const propuesta = propuestaPmos(evaluacion);
    const { data, setData, post, processing, reset, errors } = useForm({
        id_consulta_endocrinologica: existente?.id_consulta_endocrinologica ?? idConsulta ?? '' as number | string,
        fecha_diagnostico: existente?.fecha_diagnostico ?? hoy,
        cumple_alteracion_ovulatoria: existente?.cumple_alteracion_ovulatoria ?? evaluacion.cumple_alteracion_ovulatoria,
        cumple_hiperandrogenismo_clinico: existente?.cumple_hiperandrogenismo_clinico ?? evaluacion.cumple_hiperandrogenismo_clinico,
        cumple_hiperandrogenismo_bioquimico: existente?.cumple_hiperandrogenismo_bioquimico ?? evaluacion.cumple_hiperandrogenismo_bioquimico,
        cumple_hiperandrogenismo: existente?.cumple_hiperandrogenismo ?? evaluacion.cumple_hiperandrogenismo,
        tipo_hiperandrogenismo: existente?.tipo_hiperandrogenismo ?? evaluacion.tipo_hiperandrogenismo,
        cumple_morfologia_ovarica: existente?.cumple_morfologia_ovarica ?? evaluacion.cumple_morfologia_ovarica,
        total_criterios_rotterdam: existente?.total_criterios_rotterdam ?? evaluacion.total_criterios_rotterdam,
        fenotipo_pmos: normalizarFenotipoRegistro(existente?.fenotipo_pmos ?? propuesta.fenotipo),
        diagnostico_confirmado: existente?.diagnostico_confirmado || propuesta.confirmado,
        diagnosticos_diferenciales_descartados: existente?.diagnosticos_diferenciales_descartados ?? evaluacion.diagnosticos_diferenciales_descartados,
        severidad_clinica: existente?.severidad_clinica && existente.severidad_clinica !== 'no_clasificada' ? existente.severidad_clinica : propuesta.severidad,
        riesgo_metabolico: existente?.riesgo_metabolico && existente.riesgo_metabolico !== 'no_evaluado' ? existente.riesgo_metabolico : propuesta.riesgo,
        conclusion_medica: existente?.conclusion_medica ?? propuesta.conclusion,
        recomendaciones_medicas: existente?.recomendaciones_medicas ?? propuesta.recomendaciones,
        id_historia_menstrual: evaluacion.id_historia_menstrual ?? '' as number | string,
        id_historia_hiperandrogenica: evaluacion.id_historia_hiperandrogenica ?? '' as number | string,
        id_perfil_androgenico: evaluacion.id_perfil_androgenico ?? '' as number | string,
        id_perfil_gonadotropo: '' as number | string,
        id_diferencial_endocrino: evaluacion.id_diferencial_endocrino ?? '' as number | string,
        id_ecografia: evaluacion.id_ecografia ?? '' as number | string,
    });
    const [fenotipoManual, setFenotipoManual] = useState(false);
    const fenotipoSugerido = calcularFenotipo(
        data.cumple_alteracion_ovulatoria,
        data.cumple_hiperandrogenismo_clinico || data.cumple_hiperandrogenismo_bioquimico,
        data.cumple_morfologia_ovarica,
    );

    useEffect(() => {
        if (abierto) setFenotipoManual(false);
    }, [abierto]);

    useEffect(() => {
        if (!abierto || existente) return;

        setData('id_consulta_endocrinologica', idConsulta ?? '');
        setData('cumple_alteracion_ovulatoria', evaluacion.cumple_alteracion_ovulatoria);
        setData('cumple_hiperandrogenismo_clinico', evaluacion.cumple_hiperandrogenismo_clinico);
        setData('cumple_hiperandrogenismo_bioquimico', evaluacion.cumple_hiperandrogenismo_bioquimico);
        setData('cumple_hiperandrogenismo', evaluacion.cumple_hiperandrogenismo);
        setData('tipo_hiperandrogenismo', evaluacion.tipo_hiperandrogenismo);
        setData('cumple_morfologia_ovarica', evaluacion.cumple_morfologia_ovarica);
        setData('total_criterios_rotterdam', evaluacion.total_criterios_rotterdam);
        setData('diagnosticos_diferenciales_descartados', evaluacion.diagnosticos_diferenciales_descartados);
        setData('id_historia_menstrual', evaluacion.id_historia_menstrual ?? '');
        setData('id_historia_hiperandrogenica', evaluacion.id_historia_hiperandrogenica ?? '');
        setData('id_perfil_androgenico', evaluacion.id_perfil_androgenico ?? '');
        setData('id_diferencial_endocrino', evaluacion.id_diferencial_endocrino ?? '');
        setData('id_ecografia', evaluacion.id_ecografia ?? '');
        setData('severidad_clinica', propuesta.severidad);
        setData('riesgo_metabolico', propuesta.riesgo);
    }, [
        abierto, existente, idConsulta, evaluacion.cumple_alteracion_ovulatoria,
        evaluacion.cumple_hiperandrogenismo_clinico, evaluacion.cumple_hiperandrogenismo_bioquimico,
        evaluacion.cumple_hiperandrogenismo, evaluacion.tipo_hiperandrogenismo,
        evaluacion.cumple_morfologia_ovarica, evaluacion.total_criterios_rotterdam,
        evaluacion.diagnosticos_diferenciales_descartados, evaluacion.id_historia_menstrual,
        evaluacion.id_historia_hiperandrogenica, evaluacion.id_perfil_androgenico,
        evaluacion.id_diferencial_endocrino, evaluacion.id_ecografia, propuesta.severidad, propuesta.riesgo,
    ]);

    useEffect(() => {
        if (abierto && !fenotipoManual) {
            setData('fenotipo_pmos', fenotipoSugerido);
        }
    }, [abierto, fenotipoManual, fenotipoSugerido, setData]);

    if (!abierto) return null;

    const cerrar = () => { reset(); onCerrar(); };
    const handleSubmit = (evento: React.FormEvent) => {
        evento.preventDefault();
        const url = esEdicion
            ? `/endocrinologo/pacientes/${idPaciente}/diagnostico-pmos/${existente!.id_diagnostico_pmos}?_method=PUT`
            : `/endocrinologo/pacientes/${idPaciente}/diagnostico-pmos`;
        post(url, { preserveScroll: true, onSuccess: cerrar });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-[3px]">
            <div className="relative max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-surface-border bg-surface-card shadow-2xl dark:border-surface-border-dark dark:bg-surface-card-dark">
                <div className="sticky top-0 z-10 flex items-center justify-between rounded-t-2xl border-b border-surface-border bg-surface-card px-6 py-4 dark:border-surface-border-dark dark:bg-surface-card-dark">
                    <div className="flex items-center gap-3">
                        <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-green/15 text-brand-green-dark dark:text-brand-green"><Stethoscope size={18} strokeWidth={1.8} /></div>
                        <div><h2 className="text-[16px] font-bold text-ink dark:text-ink-dark">{esEdicion ? 'Actualizar diagnóstico SOMP' : 'Registrar diagnóstico SOMP'}</h2><p className="text-[11px] text-ink-muted dark:text-ink-muted-dark">La evidencia clínica se precarga para su revisión profesional.</p></div>
                    </div>
                    <button type="button" onClick={cerrar} className="flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted transition-colors hover:bg-black/[0.05] dark:text-ink-muted-dark dark:hover:bg-white/[0.06]"><X size={18} strokeWidth={1.8} /></button>
                </div>

                <form onSubmit={handleSubmit} className="space-y-6 p-6">
                    {Object.keys(errors).length > 0 && (
                        <div className="rounded-xl border border-category-fruits/30 bg-category-fruits/10 px-4 py-3 text-[12px] text-category-fruits">
                            <p className="font-semibold">No se pudo guardar el diagnóstico.</p>
                            <ul className="mt-1 list-disc space-y-0.5 pl-4">
                                {Object.entries(errors).map(([campo, mensaje]) => <li key={campo}>{String(mensaje)}</li>)}
                            </ul>
                        </div>
                    )}
                    <div className="max-w-[230px]"><Etiqueta icono={<CalendarDays size={11} />}>Fecha del diagnóstico</Etiqueta><input type="date" className={campo} value={data.fecha_diagnostico} onChange={e => setData('fecha_diagnostico', e.target.value)} required /></div>

                    <Seccion titulo="Criterios de Rotterdam" descripcion="Verifica la evidencia clínica y paraclínica disponible.">
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <Criterio label="Alteración ovulatoria" detalle="Ciclos irregulares o anovulación documentada" checked={data.cumple_alteracion_ovulatoria} onChange={v => setData('cumple_alteracion_ovulatoria', v)} />
                            <Criterio label="Hiperandrogenismo clínico" detalle="Hallazgos clínicos compatibles" checked={data.cumple_hiperandrogenismo_clinico} onChange={v => setData('cumple_hiperandrogenismo_clinico', v)} />
                            <Criterio label="Hiperandrogenismo bioquímico" detalle="Resultados de laboratorio compatibles" checked={data.cumple_hiperandrogenismo_bioquimico} onChange={v => setData('cumple_hiperandrogenismo_bioquimico', v)} />
                            <Criterio label="Morfología ovárica compatible" detalle="Ecografía con patrón compatible" checked={data.cumple_morfologia_ovarica} onChange={v => setData('cumple_morfologia_ovarica', v)} />
                            <Criterio label="Diferenciales descartados" detalle="Se excluyeron causas endocrinas alternativas" checked={data.diagnosticos_diferenciales_descartados} onChange={v => setData('diagnosticos_diferenciales_descartados', v)} />
                        </div>
                    </Seccion>

                    <Seccion titulo="Decisión y clasificación" descripcion="Define el diagnóstico final y su estratificación clínica.">
                        <PropuestaSistema severidad={propuesta.severidad} riesgo={propuesta.riesgo} fundamentos={propuesta.fundamentos} />
                        <div className="mb-3"><Criterio label="Diagnóstico SOMP confirmado" detalle="Marcar solamente cuando el criterio clínico sea concluyente" checked={data.diagnostico_confirmado} onChange={v => setData('diagnostico_confirmado', v)} destacado /></div>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <FenotipoAutomatico value={data.fenotipo_pmos} sugerido={fenotipoSugerido} esManual={fenotipoManual} onChange={v => { setFenotipoManual(true); setData('fenotipo_pmos', v); }} onRestablecer={() => { setFenotipoManual(false); setData('fenotipo_pmos', fenotipoSugerido); }} />
                            <Select label="Severidad clínica" value={data.severidad_clinica} onChange={v => setData('severidad_clinica', v as 'no_clasificada' | 'leve' | 'moderada' | 'severa')} opciones={[['no_clasificada', 'No clasificada'], ['leve', 'Leve'], ['moderada', 'Moderada'], ['severa', 'Severa']]} />
                            <Select label="Riesgo metabólico" value={data.riesgo_metabolico} onChange={v => setData('riesgo_metabolico', v as 'no_evaluado' | 'bajo' | 'moderado' | 'alto')} opciones={[['no_evaluado', 'No evaluado'], ['bajo', 'Bajo'], ['moderado', 'Moderado'], ['alto', 'Alto']]} />
                        </div>
                    </Seccion>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2"><Texto label="Conclusión médica" value={data.conclusion_medica} onChange={v => setData('conclusion_medica', v)} /><Texto label="Recomendaciones médicas" value={data.recomendaciones_medicas} onChange={v => setData('recomendaciones_medicas', v)} /></div>
                    <div className="flex items-center justify-end gap-3 border-t border-surface-border pt-4 dark:border-surface-border-dark"><Boton type="button" variante="ghost" tamano="sm" onClick={cerrar} disabled={processing}>Cancelar</Boton><Boton type="submit" variante="primary" tamano="md" disabled={processing}><Save size={14} strokeWidth={1.8} />{processing ? 'Guardando...' : esEdicion ? 'Guardar cambios' : 'Confirmar diagnóstico'}</Boton></div>
                </form>
            </div>
        </div>
    );
}

function Etiqueta({ children, icono }: { children: React.ReactNode; icono?: React.ReactNode }) { return <p className="mb-1.5 flex items-center gap-1.5 text-[10.5px] font-semibold text-ink-muted dark:text-ink-muted-dark">{icono}{children}</p>; }
function Seccion({ titulo, descripcion, children }: { titulo: string; descripcion: string; children: React.ReactNode }) { return <section><div className="mb-3"><p className="text-[12px] font-semibold text-ink dark:text-ink-dark">{titulo}</p><p className="text-[10.5px] text-ink-muted dark:text-ink-muted-dark">{descripcion}</p></div>{children}</section>; }
function Criterio({ label, detalle, checked, onChange, destacado = false }: { label: string; detalle: string; checked: boolean; onChange: (v: boolean) => void; destacado?: boolean }) { return <label className={`flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 transition-colors ${destacado && checked ? 'border-brand-green/35 bg-brand-green/[0.05] dark:bg-brand-green/[0.07]' : 'border-surface-border hover:border-brand-green/30 dark:border-surface-border-dark dark:hover:border-brand-green/30'}`}><input type="checkbox" checked={checked} onChange={e => onChange(e.target.checked)} className="mt-0.5 h-4 w-4 shrink-0 rounded border-surface-border text-brand-green focus:ring-brand-green/30 dark:border-surface-border-dark" /><span><span className="block text-[12.5px] font-semibold text-ink dark:text-ink-dark">{label}</span><span className="block text-[10.5px] text-ink-muted dark:text-ink-muted-dark">{detalle}</span></span></label>; }
function Select({ label, value, onChange, opciones }: { label: string; value: string; onChange: (v: string) => void; opciones: [string, string][] }) { return <label><Etiqueta>{label}</Etiqueta><select className={campo} value={value} onChange={e => onChange(e.target.value)}>{opciones.map(([valor, texto]) => <option key={valor} value={valor}>{texto}</option>)}</select></label>; }
function Texto({ label, value, onChange }: { label: string; value: string; onChange: (v: string) => void }) { return <label><Etiqueta>{label}</Etiqueta><textarea rows={4} maxLength={3000} className={`${campo} min-h-[104px] resize-y`} value={value} onChange={e => onChange(e.target.value)} /></label>; }
function PropuestaSistema({ severidad, riesgo, fundamentos }: { severidad:string; riesgo:string; fundamentos:string[] }) { return <div className="mb-3 rounded-xl border border-brand-green/20 bg-brand-green/[0.04] px-4 py-3 text-[10.5px] dark:bg-brand-green/[0.07]"><p className="font-semibold text-brand-green-dark dark:text-brand-green">Propuesta del sistema con datos actuales</p><p className="mt-0.5 text-ink-muted dark:text-ink-muted-dark">Cuando reúne dos criterios de Rotterdam y los diferenciales están descartados, el sistema propone la confirmación de SOMP.</p><p className="mt-1.5 text-ink-muted dark:text-ink-muted-dark">Severidad sugerida: <b>{etiquetaValor(severidad)}</b> <span className="mx-1">·</span> Riesgo metabólico: <b>{etiquetaValor(riesgo)}</b>.</p>{fundamentos.length > 0 && <p className="mt-1.5 text-ink-muted dark:text-ink-muted-dark">Considera: {fundamentos.join(' · ')}.</p>}<p className="mt-1.5 text-[10px] text-ink-muted dark:text-ink-muted-dark">El endocrinólogo puede ajustar ambos valores con su criterio profesional.</p></div>; }
function etiquetaValor(valor:string) { return valor.replaceAll('_', ' ').replace(/^./, letra => letra.toUpperCase()); }
function propuestaPmos(evaluacion: EvaluacionPmosData) {
    const criterios = evaluacion.total_criterios_rotterdam;
    const compatible = evaluacion.diagnostico_sugerido === 'compatible_pmos';
    const conclusion = compatible
        ? `La evaluación automática identifica ${criterios} criterios de Rotterdam y diagnósticos diferenciales descartados. Hallazgos compatibles con SOMP; requiere validación clínica del endocrinólogo.`
        : evaluacion.diagnostico_sugerido === 'pendiente_descartar_diferenciales'
            ? `La evaluación automática identifica ${criterios} criterios de Rotterdam. Se requiere descartar diagnósticos diferenciales antes de confirmar SOMP.`
            : evaluacion.diagnostico_sugerido === 'no_compatible'
                ? 'La evaluación automática no identifica criterios suficientes compatibles con SOMP en los registros disponibles.'
                : 'La evaluación automática no cuenta con información clínica suficiente para establecer una propuesta diagnóstica de SOMP.';

    return {
        confirmado: compatible,
        fenotipo: evaluacion.fenotipo_sugerido ?? 'no_clasificado',
        severidad: evaluacion.severidad_clinica_sugerida ?? (criterios >= 3 ? 'severa' : criterios >= 2 ? 'moderada' : criterios === 1 ? 'leve' : 'no_clasificada'),
        riesgo: evaluacion.riesgo_metabolico_sugerido ?? 'no_evaluado',
        fundamentos: evaluacion.fundamentos_riesgo_metabolico ?? [],
        conclusion,
        recomendaciones: 'Corroborar la información registrada, integrar el contexto clínico de la paciente y definir la conducta de seguimiento correspondiente.',
    };
}

function normalizarFenotipoRegistro(fenotipo?: string | null): string {
    const equivalencias: Record<string, string> = {
        A: 'A_clasico_completo',
        B: 'B_hiperandrogenico_anovulatorio',
        C: 'C_ovulatorio',
        D: 'D_no_hiperandrogenico',
    };

    return equivalencias[fenotipo ?? ''] ?? fenotipo ?? 'no_clasificado';
}

function calcularFenotipo(ovulacion: boolean, hiperandrogenismo: boolean, morfologia: boolean): string {
    if (ovulacion && hiperandrogenismo && morfologia) return 'A_clasico_completo';
    if (ovulacion && hiperandrogenismo) return 'B_hiperandrogenico_anovulatorio';
    if (hiperandrogenismo && morfologia) return 'C_ovulatorio';
    if (ovulacion && morfologia) return 'D_no_hiperandrogenico';
    return 'no_clasificado';
}

function FenotipoAutomatico({ value, sugerido, esManual, onChange, onRestablecer }: { value: string; sugerido: string; esManual: boolean; onChange: (value: string) => void; onRestablecer: () => void }) {
    const opciones: [string, string][] = [['no_clasificado', 'No clasificado'], ['A_clasico_completo', 'A · Clásico completo'], ['B_hiperandrogenico_anovulatorio', 'B · Hiperandrogénico anovulatorio'], ['C_ovulatorio', 'C · Ovulatorio'], ['D_no_hiperandrogenico', 'D · No hiperandrogénico']];

    return <div><Etiqueta>Fenotipo SOMP</Etiqueta><div className="rounded-xl border border-brand-green/20 bg-brand-green/[0.04] p-2 dark:bg-brand-green/[0.07]"><p className="mb-1.5 px-1 text-[10px] font-semibold text-brand-green-dark dark:text-brand-green">{esManual ? 'Ajuste manual del endocrinólogo' : `Calculado por el sistema: ${etiquetaFenotipo(sugerido)}`}</p><select className={campo} value={value} onChange={e => onChange(e.target.value)}>{opciones.map(([valor, texto]) => <option key={valor} value={valor}>{texto}</option>)}</select>{esManual && <button type="button" className="mt-1.5 px-1 text-[10px] font-semibold text-brand-green-dark underline underline-offset-2 dark:text-brand-green" onClick={onRestablecer}>Restablecer sugerencia automática</button>}</div></div>;
}

function etiquetaFenotipo(fenotipo: string): string {
    return ({ A_clasico_completo: 'A · Clásico completo', B_hiperandrogenico_anovulatorio: 'B · Hiperandrogénico anovulatorio', C_ovulatorio: 'C · Ovulatorio', D_no_hiperandrogenico: 'D · No hiperandrogénico', no_clasificado: 'No clasificado' } as Record<string, string>)[fenotipo] ?? 'No clasificado';
}
