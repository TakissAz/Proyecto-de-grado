import { useForm } from '@inertiajs/react';
import { X, Heart, Save, Plus, ThumbsUp, ThumbsDown, Salad, Flame, Sparkles, Cherry } from 'lucide-react';
import { useEffect, useState, useRef } from 'react';
import { Boton } from '@/Components/ui/boton';
import PortalModal from '@/Components/ui/portal-modal';
import clsx from 'clsx';
import type { Registro } from '../../tipos';

interface Props {
    abierto: boolean;
    cerrar: () => void;
    registro: Registro | null;
    pacienteId: number;
}

const CAMPOS: { name: string; label: string; placeholder: string; icono: typeof Heart; color: string; tagClass: string }[] = [
    { name: 'alimentos_preferidos', label: 'Alimentos preferidos', placeholder: 'Ej.: tomate', icono: ThumbsUp, color: 'text-brand-green-dark dark:text-brand-green', tagClass: 'bg-brand-green/12 text-brand-green-dark dark:text-brand-green' },
    { name: 'alimentos_no_preferidos', label: 'Alimentos no preferidos', placeholder: 'Ej.: trigo', icono: ThumbsDown, color: 'text-category-fruits', tagClass: 'bg-category-fruits/12 text-category-fruits' },
    { name: 'comidas_preferidas', label: 'Comidas preferidas', placeholder: 'Ej.: pollo a la brasa', icono: Salad, color: 'text-category-dairy', tagClass: 'bg-category-dairy/12 text-category-dairy' },
    { name: 'comidas_frecuentes', label: 'Comidas frecuentes', placeholder: 'Ej.: arroz', icono: Flame, color: 'text-brand-orange', tagClass: 'bg-brand-orange/12 text-brand-orange' },
    { name: 'preparaciones_preferidas', label: 'Preparaciones preferidas', placeholder: 'Ej.: al vapor', icono: Sparkles, color: 'text-info', tagClass: 'bg-info/12 text-info' },
    { name: 'sabores_preferidos', label: 'Sabores preferidos', placeholder: 'Ej.: salado', icono: Cherry, color: 'text-category-fruits', tagClass: 'bg-category-fruits/12 text-category-fruits' },
];

const BLOQUES = [
    { titulo: 'Alimentos y comidas', detalle: 'Identifica lo que la paciente suele elegir o evitar.', campos: ['alimentos_preferidos', 'alimentos_no_preferidos', 'comidas_preferidas', 'comidas_frecuentes'] },
    { titulo: 'Preparación y sabores', detalle: 'Registra cómo prefiere consumir sus alimentos.', campos: ['preparaciones_preferidas', 'sabores_preferidos'] },
];

function parseTags(valor: string): string[] {
    return valor.split(',').map(s => s.trim()).filter(Boolean);
}

function joinTags(tags: string[]): string {
    return tags.join(', ');
}

export default function ModalPreferencias({ abierto, cerrar, registro, pacienteId }: Props) {
    const id = registro ? (registro['id_preferencia_alimentaria'] ?? registro['id']) : null;
    const url = id
        ? `/nutricionista/pacientes/${pacienteId}/perfil-nutricional/preferencias/${id}`
        : `/nutricionista/pacientes/${pacienteId}/perfil-nutricional/preferencias`;

    const valoresIniciales = {
        alimentos_preferidos: String(registro?.alimentos_preferidos ?? ''),
        alimentos_no_preferidos: String(registro?.alimentos_no_preferidos ?? ''),
        comidas_preferidas: String(registro?.comidas_preferidas ?? ''),
        comidas_frecuentes: String(registro?.comidas_frecuentes ?? ''),
        preparaciones_preferidas: String(registro?.preparaciones_preferidas ?? ''),
        sabores_preferidos: String(registro?.sabores_preferidos ?? ''),
        observaciones: String(registro?.observaciones ?? ''),
    };
    const { data, setData, post, put, processing, errors, clearErrors, reset } = useForm(valoresIniciales);

    useEffect(() => { if (abierto) { setData(valoresIniciales); clearErrors(); } }, [abierto, id]);

    if (!abierto) return null;

    const enviar = (e: React.FormEvent) => {
        e.preventDefault();
        const opts = { preserveScroll: true, preserveState: true, replace: true, showProgress: false, onSuccess: () => { reset(); cerrar(); } };
        id ? put(url, opts) : post(url, opts);
    };

    return (
        <PortalModal>
        <div className="fixed inset-0 z-[1000] flex items-center justify-center overflow-y-auto bg-black/65 p-4 backdrop-blur-sm">
            <div className="relative w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl border border-surface-border bg-surface-card shadow-2xl dark:border-surface-border-dark dark:bg-surface-card-dark">

                {/* Header */}
                <div className="sticky top-0 z-10 flex items-center justify-between rounded-t-2xl border-b border-surface-border bg-surface-card px-6 py-4 dark:border-surface-border-dark dark:bg-surface-card-dark">
                    <div className="flex items-center gap-3">
                        <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-category-dairy/15 text-category-dairy">
                            <Heart size={18} strokeWidth={1.8} />
                        </div>
                        <div>
                            <h2 className="text-[16px] font-bold text-ink dark:text-ink-dark">
                                {id ? 'Editar preferencias' : 'Registrar preferencias'}
                            </h2>
                            <p className="text-[11px] text-ink-muted dark:text-ink-muted-dark">
                                Información que ayuda a personalizar el plan alimentario
                            </p>
                        </div>
                    </div>
                    <button type="button" onClick={cerrar} className="flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted hover:bg-black/[0.05] dark:text-ink-muted-dark dark:hover:bg-white/[0.06]">
                        <X size={18} strokeWidth={1.8} />
                    </button>
                </div>

                {/* Form */}
                <form onSubmit={enviar} className="space-y-5 p-6">
                    <p className="border-l-2 border-category-dairy/60 pl-2.5 text-[10.5px] leading-relaxed text-ink-muted dark:text-ink-muted-dark">
                        Escribe un elemento y presiona <strong className="font-semibold text-ink dark:text-ink-dark">Enter</strong> para añadirlo. Puedes quitar cualquier etiqueta con la ×.
                    </p>

                    {BLOQUES.map(({ titulo, detalle, campos }) => (
                        <section key={titulo} className="space-y-3">
                            <div>
                                <h3 className="text-[11.5px] font-bold text-ink dark:text-ink-dark">{titulo}</h3>
                                <p className="mt-0.5 text-[10px] text-ink-muted dark:text-ink-muted-dark">{detalle}</p>
                            </div>
                            <div className="grid grid-cols-1 gap-x-5 gap-y-3.5 sm:grid-cols-2">
                                {CAMPOS.filter(campo => campos.includes(campo.name)).map(campo => (
                                    <CampoTags
                                        key={campo.name}
                                        label={campo.label}
                                        placeholder={campo.placeholder}
                                        icono={<campo.icono size={13} strokeWidth={1.8} className={campo.color} />}
                                        tagClass={campo.tagClass}
                                        valor={(data as any)[campo.name]}
                                        onChange={(v) => setData(campo.name as any, v)}
                                        error={(errors as any)[campo.name]}
                                    />
                                ))}
                            </div>
                        </section>
                    ))}

                    {/* Observaciones */}
                    <div>
                        <p className="mb-1.5 text-[10.5px] font-semibold text-ink-muted dark:text-ink-muted-dark">Observaciones adicionales</p>
                        <textarea
                            value={data.observaciones}
                            onChange={e => setData('observaciones', e.target.value)}
                            rows={2}
                            placeholder="Notas adicionales..."
                            className="w-full resize-none rounded-xl border border-surface-border bg-[#FAF9F6] px-3.5 py-3 text-[12px] text-ink outline-none placeholder:text-ink-muted/40 focus:border-brand-green/50 focus:ring-0 dark:border-surface-border-dark dark:bg-[#20232B] dark:text-ink-dark"
                        />
                    </div>

                    {/* Footer */}
                    <div className="flex items-center justify-end gap-3 border-t border-surface-border pt-4 dark:border-surface-border-dark">
                        <Boton type="button" variante="ghost" tamano="sm" onClick={cerrar}>Cancelar</Boton>
                        <Boton type="submit" variante="primary" tamano="md" disabled={processing}>
                            <Save size={14} strokeWidth={1.8} />
                            {processing ? 'Guardando...' : (id ? 'Actualizar' : 'Registrar')}
                        </Boton>
                    </div>
                </form>
            </div>
        </div>
        </PortalModal>
    );
}

/* ── Campo de Tags ── */
function CampoTags({ label, placeholder, icono, tagClass, valor, onChange, error }: {
    label: string;
    placeholder: string;
    icono: React.ReactNode;
    tagClass: string;
    valor: string;
    onChange: (v: string) => void;
    error?: string;
}) {
    const [inputVal, setInputVal] = useState('');
    const inputRef = useRef<HTMLInputElement>(null);
    const tags = parseTags(valor);

    function agregar(tag: string) {
        const limpio = tag.trim();
        if (!limpio) return;
        if (tags.includes(limpio)) return;
        onChange(joinTags([...tags, limpio]));
        setInputVal('');
    }

    function quitar(index: number) {
        onChange(joinTags(tags.filter((_, i) => i !== index)));
    }

    function handleKeyDown(e: React.KeyboardEvent<HTMLInputElement>) {
        if (e.key === 'Enter') {
            e.preventDefault();
            agregar(inputVal);
        }
        if (e.key === 'Backspace' && !inputVal && tags.length > 0) {
            quitar(tags.length - 1);
        }
    }

    return (
        <div>
            <div className="mb-1.5 flex items-center gap-1.5">
                {icono}
                <p className="text-[10.5px] font-semibold text-ink dark:text-ink-dark">{label}</p>
            </div>

            <div
                className="flex min-h-[48px] flex-wrap items-center gap-1.5 rounded-xl border border-surface-border bg-black/[0.015] px-2.5 py-2 transition-colors dark:border-surface-border-dark dark:bg-white/[0.02] focus-within:border-brand-green/50 focus-within:bg-brand-green/[0.025]"
                onClick={() => inputRef.current?.focus()}
            >
                {tags.map((tag, i) => (
                    <span
                        key={`${tag}-${i}`}
                        className={clsx('inline-flex items-center gap-1 rounded-md px-2 py-1 text-[10.5px] font-semibold', tagClass)}
                    >
                        {tag}
                        <button
                            type="button"
                            onClick={(e) => { e.stopPropagation(); quitar(i); }}
                            className="flex h-3.5 w-3.5 items-center justify-center rounded-full text-[10px] opacity-70 transition-opacity hover:opacity-100"
                        >
                            ×
                        </button>
                    </span>
                ))}
                <input
                    ref={inputRef}
                    type="text"
                    value={inputVal}
                    onChange={(e) => setInputVal(e.target.value)}
                    onKeyDown={handleKeyDown}
                    onBlur={() => { if (inputVal.trim()) agregar(inputVal); }}
                    placeholder={tags.length === 0 ? placeholder : ''}
                    className="min-w-[92px] flex-1 !border-0 !bg-transparent !p-0 !text-[11.5px] !text-ink !shadow-none outline-none placeholder:!text-ink-muted/45 focus:!border-0 focus:!outline-none focus:!ring-0 dark:!text-ink-dark"
                />
            </div>
            {error && <p className="mt-1 text-[10px] text-category-fruits">{error}</p>}
        </div>
    );
}
