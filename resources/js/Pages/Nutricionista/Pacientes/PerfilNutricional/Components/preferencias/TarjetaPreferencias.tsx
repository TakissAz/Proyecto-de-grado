import { Heart, Plus, Edit, History, ThumbsUp, ThumbsDown, Salad, Flame, Sparkles, Cherry, Info } from 'lucide-react';
import { Link } from '@inertiajs/react';
import { Boton } from '@/Components/ui/boton';
import { Badge } from '@/Components/ui/badge';
import clsx from 'clsx';
import type { Registro } from '../../tipos';

interface Props {
    registro: Registro | null;
    onRegistrar: () => void;
    onEditar: () => void;
    bloqueada?: boolean;
    idPaciente?: number;
}

const SECCIONES: { key: string; label: string; icono: typeof Heart; color: string; bgColor: string; borderColor: string; badgeColor: 'green' | 'red' | 'orange' | 'purple' | 'gray' }[] = [
    { key: 'alimentos_preferidos', label: 'Alimentos preferidos', icono: ThumbsUp, color: 'text-brand-green-dark dark:text-brand-green', bgColor: 'bg-brand-green/[0.05] dark:bg-brand-green/[0.06]', borderColor: 'border-brand-green/20', badgeColor: 'green' },
    { key: 'alimentos_no_preferidos', label: 'No preferidos', icono: ThumbsDown, color: 'text-category-fruits', bgColor: 'bg-category-fruits/[0.04] dark:bg-category-fruits/[0.05]', borderColor: 'border-category-fruits/20', badgeColor: 'red' },
    { key: 'comidas_preferidas', label: 'Comidas preferidas', icono: Salad, color: 'text-category-dairy', bgColor: 'bg-category-dairy/[0.05] dark:bg-category-dairy/[0.06]', borderColor: 'border-category-dairy/20', badgeColor: 'purple' },
    { key: 'comidas_frecuentes', label: 'Comidas frecuentes', icono: Flame, color: 'text-brand-orange', bgColor: 'bg-brand-orange/[0.04] dark:bg-brand-orange/[0.05]', borderColor: 'border-brand-orange/20', badgeColor: 'orange' },
    { key: 'preparaciones_preferidas', label: 'Preparaciones', icono: Sparkles, color: 'text-info', bgColor: 'bg-info/[0.04] dark:bg-info/[0.05]', borderColor: 'border-info/20', badgeColor: 'gray' },
    { key: 'sabores_preferidos', label: 'Sabores', icono: Cherry, color: 'text-category-fruits', bgColor: 'bg-category-fruits/[0.03] dark:bg-category-fruits/[0.04]', borderColor: 'border-category-fruits/15', badgeColor: 'red' },
];

export default function TarjetaPreferencias({ registro, onRegistrar, onEditar, bloqueada, idPaciente }: Props) {
    if (!registro) {
        return (
            <div className="flex flex-col items-center gap-3 py-6 text-center">
                <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-category-dairy/10">
                    <Heart size={18} strokeWidth={1.5} className="text-ink-muted/30 dark:text-ink-muted-dark/30" />
                </div>
                <div>
                    <p className="text-[12.5px] font-semibold text-ink dark:text-ink-dark">Sin preferencias registradas</p>
                    <p className="text-[10.5px] text-ink-muted dark:text-ink-muted-dark mt-0.5">Conocer los gustos permite diseñar planes más adherentes</p>
                </div>
                <Boton variante="primary" tamano="sm" onClick={onRegistrar} disabled={bloqueada}>
                    <Plus size={13} strokeWidth={1.8} /> Registrar
                </Boton>
            </div>
        );
    }

    const seccionesConDatos = SECCIONES.filter(s => registro[s.key]);
    const totalItems = seccionesConDatos.reduce((total, seccion) => (
        total + String(registro[seccion.key]).split(',').map(item => item.trim()).filter(Boolean).length
    ), 0);

    return (
        <div className="space-y-3">
            <header className="flex flex-col gap-3 border-b border-surface-border pb-3 dark:border-surface-border-dark sm:flex-row sm:items-center sm:justify-between">
                <div className="flex min-w-0 items-center gap-3">
                    <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-category-dairy/12 text-category-dairy">
                        <Heart size={17} strokeWidth={1.8} />
                    </div>
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <h3 className="text-[13px] font-bold text-ink dark:text-ink-dark">Preferencias alimentarias</h3>
                            <Badge color="purple">{seccionesConDatos.length} categorías</Badge>
                        </div>
                        <p className="mt-0.5 text-[10.5px] text-ink-muted dark:text-ink-muted-dark">{totalItems} elemento(s) registrados para personalizar el plan.</p>
                    </div>
                </div>
                <div className="flex shrink-0 items-center gap-1.5">
                    <Boton variante="primary" tamano="xs" onClick={onRegistrar}><Plus size={11} /> Nueva versión</Boton>
                    {idPaciente && (
                        <Link href={`/nutricionista/pacientes/${idPaciente}/perfil-nutricional/preferencias/historial`}
                            className="inline-flex h-7 items-center gap-1 rounded-lg border border-surface-border px-2 text-[10px] font-semibold text-ink-muted transition-colors hover:bg-black/[0.03] dark:border-surface-border-dark dark:text-ink-muted-dark dark:hover:bg-white/[0.04]">
                            <History size={10} /> Historial
                        </Link>
                    )}
                    <button type="button" onClick={onEditar} className="inline-flex h-7 items-center gap-1 rounded-lg px-2 text-[10px] font-semibold text-brand-green-dark transition-colors hover:bg-brand-green/10 dark:text-brand-green">
                        <Edit size={10} /> Editar
                    </button>
                </div>
            </header>

            <p className="flex items-center gap-1.5 border-l-2 border-info/60 pl-2.5 text-[10px] leading-relaxed text-ink-muted dark:text-ink-muted-dark">
                <Info size={12} className="shrink-0 text-info" /> Nueva versión conserva el registro actual en el historial; editar solo corrige el vigente.
            </p>

            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                {SECCIONES.map(({ key, label, icono: Icon, color, bgColor, borderColor, badgeColor }) => {
                    const valor = registro[key];
                    const items = valor ? String(valor).split(',').map(s => s.trim()).filter(Boolean) : [];

                    return (
                        <div key={key} className={clsx('min-h-[82px] rounded-xl border px-3.5 py-3 transition-colors', borderColor, bgColor)}>
                            <div className="mb-2 flex items-center gap-1.5">
                                <Icon size={12} strokeWidth={1.8} className={color} />
                                <p className="text-[9.5px] font-semibold uppercase tracking-wider text-ink-muted dark:text-ink-muted-dark">{label}</p>
                            </div>
                            <div className="flex flex-wrap gap-1">
                                {items.length ? items.map((item, i) => (
                                    <Badge key={`${key}-${i}`} color={badgeColor}>{item}</Badge>
                                )) : <span className="text-[10.5px] italic text-ink-muted/70 dark:text-ink-muted-dark/70">Sin información registrada</span>}
                            </div>
                        </div>
                    );
                })}
            </div>

            {/* Observaciones */}
            {registro.observaciones && (
                <div className="border-l-2 border-category-dairy/60 bg-black/[0.015] px-3.5 py-2.5 dark:bg-white/[0.02]">
                    <p className="text-[9.5px] font-semibold uppercase tracking-wider text-ink-muted dark:text-ink-muted-dark mb-1">Observaciones</p>
                    <p className="text-[11.5px] text-ink dark:text-ink-dark leading-relaxed">{String(registro.observaciones)}</p>
                </div>
            )}
        </div>
    );
}
