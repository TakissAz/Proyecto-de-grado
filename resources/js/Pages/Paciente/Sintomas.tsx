import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import SeguimientoSintomasCard, { type HistorialSintomasPaginado, type SeguimientoSintomas } from '@/Components/paciente/SeguimientoSintomasCard';
import { Head } from '@inertiajs/react';
import { HeartPulse, MoonStar, Sparkles, SunMedium } from 'lucide-react';

interface Props { paciente: { nombre: string } | null; seguimientoSintomas: SeguimientoSintomas | null; historialSintomas: HistorialSintomasPaginado | null }

export default function Sintomas({ paciente, seguimientoSintomas, historialSintomas }: Props) {
    return <AuthenticatedLayout title="Seguimiento de síntomas">
        <Head title="Mis síntomas" />
        <main className="w-full space-y-5">
            <header className="rounded-2xl border border-surface-border bg-surface-card px-5 py-5 shadow-sm dark:border-surface-border-dark dark:bg-surface-card-dark">
                <div className="flex flex-wrap items-center justify-between gap-5">
                    <div className="flex items-start gap-3">
                        <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-patient/15 text-brand-patient dark:text-brand-patient-light"><HeartPulse size={21} /></div>
                        <div><p className="text-[9.5px] font-bold uppercase tracking-[.15em] text-brand-patient dark:text-brand-patient-light">Mi bienestar</p><h1 className="mt-0.5 text-[20px] font-bold text-ink dark:text-ink-dark">Tu check-in del día</h1><p className="mt-1 text-[11px] text-ink-muted dark:text-ink-muted-dark">{paciente?.nombre ? `${paciente.nombre}, ` : ''}cuéntanos cómo te sentiste para acompañar mejor tu plan.</p></div>
                    </div>
                    <div className="flex gap-2"><Mini icon={SunMedium} texto="Tu día"/><Mini icon={MoonStar} texto="Descanso"/><Mini icon={Sparkles} texto="A tu ritmo"/></div>
                </div>
            </header>
            <SeguimientoSintomasCard seguimiento={seguimientoSintomas} historial={historialSintomas} />
        </main>
    </AuthenticatedLayout>;
}

function Mini({ icon: Icon, texto }: { icon: typeof SunMedium; texto: string }) { return <div className="hidden items-center gap-1.5 rounded-lg border border-surface-border bg-black/[0.015] px-3 py-2 text-[9px] font-bold text-ink-muted dark:border-surface-border-dark dark:bg-white/[0.025] dark:text-ink-muted-dark sm:flex"><Icon size={13} className="text-brand-patient dark:text-brand-patient-light"/>{texto}</div>; }
