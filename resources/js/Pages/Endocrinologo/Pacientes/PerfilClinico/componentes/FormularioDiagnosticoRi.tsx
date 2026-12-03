import { useEffect, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { Activity, CalendarDays, Save, X } from 'lucide-react';
import { Boton } from '@/Components/ui/boton';
import type { DiagnosticoRiData, EvaluacionRiData } from '../tipos';

interface Props { abierto: boolean; idPaciente: number; idConsulta: number | null; evaluacion: EvaluacionRiData; existente?: DiagnosticoRiData | null; onCerrar: () => void; }
const campo = 'w-full rounded-xl border border-surface-border bg-[#FAF9F6] px-4 py-3 text-[13px] text-ink outline-none focus:border-brand-orange/50 focus:ring-0 dark:border-surface-border-dark dark:bg-[#20232B] dark:text-ink-dark';

export default function FormularioDiagnosticoRi({ abierto, idPaciente, idConsulta, evaluacion, existente, onCerrar }: Props) {
    const esEdicion = Boolean(existente);
    const hoy = new Date().toISOString().split('T')[0];
    const propuestaInicial = propuestaRiDesdeDatos({
        homa: evaluacion.homa_ir?.toString() ?? '',
        glucosa: evaluacion.glucosa_ayunas?.toString() ?? '',
        insulina: evaluacion.insulina_ayunas?.toString() ?? '',
        hba1c: evaluacion.hemoglobina_glicosilada?.toString() ?? '',
    }, evaluacion);
    const { data, setData, post, processing, reset, errors } = useForm({
        id_consulta_endocrinologica: existente?.id_consulta_endocrinologica ?? idConsulta ?? '' as number | string,
        fecha_diagnostico: existente?.fecha_diagnostico ?? hoy,
        homa_ir: existente?.homa_ir?.toString() ?? evaluacion.homa_ir?.toString() ?? '',
        glucosa_ayunas: existente?.glucosa_ayunas?.toString() ?? evaluacion.glucosa_ayunas?.toString() ?? '',
        insulina_ayunas: existente?.insulina_ayunas?.toString() ?? evaluacion.insulina_ayunas?.toString() ?? '',
        hemoglobina_glicosilada: existente?.hemoglobina_glicosilada?.toString() ?? evaluacion.hemoglobina_glicosilada?.toString() ?? '',
        resistencia_confirmada: existente?.resistencia_confirmada ?? propuestaInicial.confirmada,
        grado_resistencia: existente?.grado_resistencia ?? propuestaInicial.grado,
        riesgo_diabetes: existente?.riesgo_diabetes ?? propuestaInicial.riesgo,
        riesgo_cardiometabolico: existente?.riesgo_cardiometabolico ?? propuestaInicial.riesgo,
        conclusion_medica: existente?.conclusion_medica ?? propuestaInicial.conclusion,
        recomendaciones_medicas: existente?.recomendaciones_medicas ?? propuestaInicial.recomendaciones,
        id_glucosa_insulina: evaluacion.id_glucosa_insulina ?? '' as number | string,
        id_perfil_lipidico: evaluacion.id_perfil_lipidico ?? '' as number | string,
        id_evaluacion_fisica: evaluacion.id_evaluacion_fisica ?? '' as number | string,
    });
    const [valoracionManual, setValoracionManual] = useState(Boolean(existente));
    const propuestaActual = propuestaRiDesdeDatos({
        homa: data.homa_ir,
        glucosa: data.glucosa_ayunas,
        insulina: data.insulina_ayunas,
        hba1c: data.hemoglobina_glicosilada,
    }, evaluacion);

    useEffect(() => {
        if (abierto) setValoracionManual(Boolean(existente));
    }, [abierto, existente?.id_diagnostico_ri]);

    useEffect(() => {
        if (!abierto || existente) return;

        setData('id_consulta_endocrinologica', idConsulta ?? '');
        setData('homa_ir', evaluacion.homa_ir?.toString() ?? '');
        setData('glucosa_ayunas', evaluacion.glucosa_ayunas?.toString() ?? '');
        setData('insulina_ayunas', evaluacion.insulina_ayunas?.toString() ?? '');
        setData('hemoglobina_glicosilada', evaluacion.hemoglobina_glicosilada?.toString() ?? '');
        setData('id_glucosa_insulina', evaluacion.id_glucosa_insulina ?? '');
        setData('id_perfil_lipidico', evaluacion.id_perfil_lipidico ?? '');
        setData('id_evaluacion_fisica', evaluacion.id_evaluacion_fisica ?? '');
    }, [
        abierto, existente, idConsulta, evaluacion.homa_ir, evaluacion.glucosa_ayunas,
        evaluacion.insulina_ayunas, evaluacion.hemoglobina_glicosilada,
        evaluacion.id_glucosa_insulina, evaluacion.id_perfil_lipidico, evaluacion.id_evaluacion_fisica,
    ]);

    useEffect(() => {
        if (!abierto || valoracionManual) return;

        setData('resistencia_confirmada', propuestaActual.confirmada);
        setData('grado_resistencia', propuestaActual.grado);
        setData('riesgo_diabetes', propuestaActual.riesgo);
        setData('riesgo_cardiometabolico', propuestaActual.riesgo);
        setData('conclusion_medica', propuestaActual.conclusion);
        setData('recomendaciones_medicas', propuestaActual.recomendaciones);
    }, [
        abierto,
        valoracionManual,
        data.homa_ir,
        data.glucosa_ayunas,
        data.insulina_ayunas,
        data.hemoglobina_glicosilada,
        evaluacion.diagnostico_sugerido,
        evaluacion.homa_ir_elevado,
        evaluacion.hiperinsulinemia,
        evaluacion.alteracion_glucemica,
        evaluacion.signos_fisicos_asociados,
        evaluacion.dislipidemia_asociada,
        evaluacion.antecedentes_relevantes,
    ]);

    if (!abierto) return null;

    const cerrar = () => { reset(); onCerrar(); };
    const handleSubmit = (evento: React.FormEvent) => {
        evento.preventDefault();
        const url = esEdicion
            ? `/endocrinologo/pacientes/${idPaciente}/diagnostico-ri/${existente!.id_diagnostico_ri}?_method=PUT`
            : `/endocrinologo/pacientes/${idPaciente}/diagnostico-ri`;
        post(url, { preserveScroll: true, onSuccess: cerrar });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-[3px]">
            <div className="relative max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-surface-border bg-surface-card shadow-2xl dark:border-surface-border-dark dark:bg-surface-card-dark">
                <div className="sticky top-0 z-10 flex items-center justify-between rounded-t-2xl border-b border-surface-border bg-surface-card px-6 py-4 dark:border-surface-border-dark dark:bg-surface-card-dark">
                    <div className="flex items-center gap-3"><div className="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-orange/15 text-brand-orange"><Activity size={18} strokeWidth={1.8} /></div><div><h2 className="text-[16px] font-bold text-ink dark:text-ink-dark">{esEdicion ? 'Actualizar diagnóstico de resistencia a la insulina' : 'Registrar diagnóstico de resistencia a la insulina'}</h2><p className="text-[11px] text-ink-muted dark:text-ink-muted-dark">Los valores disponibles se precargan desde laboratorio y evaluación física.</p></div></div>
                    <button type="button" onClick={cerrar} className="flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted transition-colors hover:bg-black/[0.05] dark:text-ink-muted-dark dark:hover:bg-white/[0.06]"><X size={18} strokeWidth={1.8} /></button>
                </div>

                <form onSubmit={handleSubmit} className="space-y-6 p-6">
                    {Object.keys(errors).length > 0 && <div className="rounded-xl border border-category-fruits/30 bg-category-fruits/10 px-4 py-3 text-[12px] text-category-fruits">Revisa los datos marcados antes de guardar.</div>}
                    <div className="max-w-[230px]"><Etiqueta icono={<CalendarDays size={11} />}>Fecha del diagnóstico</Etiqueta><input type="date" required value={data.fecha_diagnostico} onChange={e => setData('fecha_diagnostico', e.target.value)} className={campo} /></div>
                    <Seccion titulo="Valores metabólicos" descripcion="Datos usados para sustentar la valoración clínica.">
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4"><Inp label="HOMA-IR" value={data.homa_ir} onChange={v => setData('homa_ir', v)} hint="≥ 2.5 sugiere RI" /><Inp label="Glucosa en ayunas" value={data.glucosa_ayunas} onChange={v => setData('glucosa_ayunas', v)} hint="mg/dL" /><Inp label="Insulina en ayunas" value={data.insulina_ayunas} onChange={v => setData('insulina_ayunas', v)} hint="µU/mL" /><Inp label="HbA1c" value={data.hemoglobina_glicosilada} onChange={v => setData('hemoglobina_glicosilada', v)} hint="Porcentaje" /></div>
                    </Seccion>
                    <Seccion titulo="Decisión y clasificación" descripcion="Confirma el diagnóstico y registra el nivel de riesgo.">
                        <PropuestaSistema propuesta={propuestaActual} esManual={valoracionManual} onRestablecer={() => setValoracionManual(false)} />
                        <div className="mb-3"><Criterio checked={data.resistencia_confirmada} onChange={v => { setValoracionManual(true); setData('resistencia_confirmada', v); }} /></div>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3"><Select label="Grado de resistencia" value={data.grado_resistencia} onChange={v => { setValoracionManual(true); setData('grado_resistencia', v); }} opciones={[['no_aplica', 'No aplica'], ['leve', 'Leve'], ['moderada', 'Moderada'], ['severa', 'Severa']]} /><Select label="Riesgo de diabetes" value={data.riesgo_diabetes} onChange={v => { setValoracionManual(true); setData('riesgo_diabetes', v); }} opciones={[['no_evaluado', 'No evaluado'], ['bajo', 'Bajo'], ['moderado', 'Moderado'], ['alto', 'Alto']]} /><Select label="Riesgo cardiometabólico" value={data.riesgo_cardiometabolico} onChange={v => { setValoracionManual(true); setData('riesgo_cardiometabolico', v); }} opciones={[['no_evaluado', 'No evaluado'], ['bajo', 'Bajo'], ['moderado', 'Moderado'], ['alto', 'Alto']]} /></div>
                    </Seccion>
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2"><Texto label="Conclusión médica" value={data.conclusion_medica} onChange={v => { setValoracionManual(true); setData('conclusion_medica', v); }} /><Texto label="Recomendaciones médicas" value={data.recomendaciones_medicas} onChange={v => { setValoracionManual(true); setData('recomendaciones_medicas', v); }} /></div>
                    <div className="flex items-center justify-end gap-3 border-t border-surface-border pt-4 dark:border-surface-border-dark"><Boton type="button" variante="ghost" tamano="sm" onClick={cerrar} disabled={processing}>Cancelar</Boton><Boton type="submit" variante="primary" tamano="md" disabled={processing}><Save size={14} strokeWidth={1.8} />{processing ? 'Guardando...' : esEdicion ? 'Guardar cambios' : 'Confirmar diagnóstico'}</Boton></div>
                </form>
            </div>
        </div>
    );
}

function Etiqueta({ children, icono }: { children: React.ReactNode; icono?: React.ReactNode }) { return <p className="mb-1.5 flex items-center gap-1.5 text-[10.5px] font-semibold text-ink-muted dark:text-ink-muted-dark">{icono}{children}</p>; }
function Seccion({ titulo, descripcion, children }: { titulo: string; descripcion: string; children: React.ReactNode }) { return <section><div className="mb-3"><p className="text-[12px] font-semibold text-ink dark:text-ink-dark">{titulo}</p><p className="text-[10.5px] text-ink-muted dark:text-ink-muted-dark">{descripcion}</p></div>{children}</section>; }
function Inp({ label, value, onChange, hint }: { label: string; value: string; onChange: (v: string) => void; hint: string }) { return <label><Etiqueta>{label}</Etiqueta><input type="number" step="0.01" value={value} onChange={e => onChange(e.target.value)} className={`${campo} [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none`} /><span className="mt-1 block text-[10px] text-ink-muted dark:text-ink-muted-dark">{hint}</span></label>; }
function Criterio({ checked, onChange }: { checked: boolean; onChange: (v: boolean) => void }) { return <label className={`flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 transition-colors ${checked ? 'border-brand-orange/35 bg-brand-orange/[0.06] dark:bg-brand-orange/[0.08]' : 'border-surface-border hover:border-brand-orange/30 dark:border-surface-border-dark dark:hover:border-brand-orange/30'}`}><input type="checkbox" checked={checked} onChange={e => onChange(e.target.checked)} className="mt-0.5 h-4 w-4 shrink-0 rounded border-surface-border text-brand-orange focus:ring-brand-orange/30 dark:border-surface-border-dark" /><span><span className="block text-[12.5px] font-semibold text-ink dark:text-ink-dark">Resistencia a la insulina confirmada</span><span className="block text-[10.5px] text-ink-muted dark:text-ink-muted-dark">Marcar solo cuando la valoración clínica sea concluyente.</span></span></label>; }
function Select({ label, value, onChange, opciones }: { label: string; value: string; onChange: (v: string) => void; opciones: [string, string][] }) { return <label><Etiqueta>{label}</Etiqueta><select className={campo} value={value} onChange={e => onChange(e.target.value)}>{opciones.map(([valor, texto]) => <option key={valor} value={valor}>{texto}</option>)}</select></label>; }
function Texto({ label, value, onChange }: { label: string; value: string; onChange: (v: string) => void }) { return <label><Etiqueta>{label}</Etiqueta><textarea rows={4} maxLength={3000} className={`${campo} min-h-[104px] resize-y`} value={value} onChange={e => onChange(e.target.value)} /></label>; }
interface PropuestaRi {
    confirmada: boolean;
    grado: string;
    riesgo: string;
    conclusion: string;
    recomendaciones: string;
    resumen: string;
}

function PropuestaSistema({ propuesta, esManual, onRestablecer }: { propuesta: PropuestaRi; esManual: boolean; onRestablecer: () => void }) {
    return <div className="mb-3 rounded-xl border border-brand-orange/25 bg-brand-orange/[0.05] px-4 py-3 text-[10.5px] dark:bg-brand-orange/[0.08]">
        <div className="flex flex-wrap items-start justify-between gap-2">
            <div><p className="font-semibold text-brand-orange">Valoración automática del sistema experto</p><p className="mt-0.5 text-ink-muted dark:text-ink-muted-dark">{propuesta.resumen}</p></div>
            {esManual && <button type="button" onClick={onRestablecer} className="rounded-lg border border-brand-orange/30 px-2.5 py-1 text-[10px] font-semibold text-brand-orange transition-colors hover:bg-brand-orange/10">Restablecer cálculo automático</button>}
        </div>
        <p className="mt-2 text-ink-muted dark:text-ink-muted-dark">{esManual ? 'La propuesta fue ajustada manualmente por el endocrinólogo.' : 'Se actualizará al modificar los valores metabólicos. El endocrinólogo puede ajustar cualquier campo.'}</p>
    </div>;
}

function propuestaRiDesdeDatos(valores: { homa: string; glucosa: string; insulina: string; hba1c: string }, evaluacion: EvaluacionRiData): PropuestaRi {
    const numero = (valor: string): number | null => {
        const convertido = Number(valor);
        return valor.trim() === '' || Number.isNaN(convertido) ? null : convertido;
    };
    const glucosa = numero(valores.glucosa);
    const insulina = numero(valores.insulina);
    const hba1c = numero(valores.hba1c);
    const homaRegistrado = numero(valores.homa);
    const homaCalculado = glucosa !== null && insulina !== null ? (glucosa * insulina) / 405 : null;
    const homa = homaRegistrado ?? homaCalculado;
    const compatible = (homa !== null && homa >= 2.5) || evaluacion.diagnostico_sugerido === 'compatible_resistencia_insulina';
    const factores = [
        homa !== null && homa >= 2.5,
        glucosa !== null && glucosa >= 100,
        hba1c !== null && hba1c >= 5.7,
        evaluacion.signos_fisicos_asociados,
        evaluacion.dislipidemia_asociada,
        evaluacion.antecedentes_relevantes,
    ].filter(Boolean).length;
    const riesgo = factores >= 4 ? 'alto' : factores >= 2 ? 'moderado' : 'bajo';
    const grado = !compatible ? 'no_aplica' : homa !== null && homa >= 5 ? 'severa' : homa !== null && homa >= 3 ? 'moderada' : 'leve';
    const detalleHoma = homa !== null ? ` HOMA-IR ${homa.toFixed(2)}.` : '';
    const conclusion = compatible
        ? `El sistema identifica hallazgos compatibles con resistencia a la insulina.${detalleHoma} Requiere validación clínica del endocrinólogo.`
        : evaluacion.diagnostico_sugerido === 'sospecha_clinica_pendiente_confirmacion'
            ? 'El sistema identifica una sospecha clínica que requiere confirmación con datos metabólicos.'
            : 'El sistema no identifica evidencia suficiente compatible con resistencia a la insulina en los datos disponibles.';

    return {
        confirmada: compatible,
        grado,
        riesgo,
        conclusion,
        recomendaciones: compatible
            ? 'Corroborar los resultados metabólicos, integrar los factores clínicos asociados y definir la conducta de seguimiento correspondiente.'
            : 'Mantener el seguimiento clínico y completar los datos metabólicos cuando corresponda.',
        resumen: compatible
            ? `Compatible con resistencia a la insulina. Grado ${grado}; riesgo ${riesgo}.${detalleHoma}`
            : 'No compatible con los datos actualmente disponibles.',
    };
}
