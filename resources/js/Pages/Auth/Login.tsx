import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Eye, EyeOff, LockKeyhole, LogIn, Mail } from 'lucide-react';
import { FormEventHandler, useState } from 'react';

function GoogleIcon() {
    return (
        <svg viewBox="0 0 24 24" aria-hidden="true" className="size-5">
            <path fill="#4285F4" d="M21.6 12.23c0-.71-.06-1.4-.18-2.07H12v3.92h5.38a4.6 4.6 0 0 1-2 3.02v2.54h3.24c1.9-1.75 2.98-4.33 2.98-7.41Z" />
            <path fill="#34A853" d="M12 22c2.7 0 4.98-.9 6.63-2.43l-3.24-2.54c-.9.6-2.05.96-3.39.96-2.61 0-4.82-1.76-5.61-4.13H3.04v2.62A10 10 0 0 0 12 22Z" />
            <path fill="#FBBC05" d="M6.39 13.86A6 6 0 0 1 6.08 12c0-.65.11-1.28.31-1.86V7.52H3.04A10 10 0 0 0 2 12c0 1.61.38 3.14 1.04 4.48l3.35-2.62Z" />
            <path fill="#EA4335" d="M12 6.01c1.47 0 2.78.5 3.82 1.49l2.88-2.88A9.66 9.66 0 0 0 12 2a10 10 0 0 0-8.96 5.52l3.35 2.62C7.18 7.77 9.39 6.01 12 6.01Z" />
        </svg>
    );
}

export default function Login({
    status,
    canResetPassword,
}: {
    status?: string;
    canResetPassword: boolean;
}) {
    const [mostrarPassword, setMostrarPassword] = useState(false);
    const flash = usePage().props.flash as { error?: string } | undefined;
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false as boolean,
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        post(route('login'), {
            preserveScroll: true,
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Iniciar sesión" />

            <div className="mb-7">
                <span className="mb-5 grid size-11 place-items-center rounded-2xl bg-brand-green/10 text-brand-green-dark dark:bg-brand-green/15 dark:text-brand-green">
                    <LogIn size={20} strokeWidth={1.8} />
                </span>
                <h1 className="text-3xl font-black tracking-[-0.035em] text-ink dark:text-ink-dark sm:text-[34px]">
                    Bienvenido a Almendra Nutrición
                </h1>
                <p className="mt-2 text-sm leading-6 text-ink-muted dark:text-ink-muted-dark">
                    Ingresa tus credenciales para continuar con tu atención.
                </p>
            </div>

            {status && (
                <div className="mb-5 rounded-xl border border-brand-green/20 bg-brand-green-soft px-4 py-3 text-xs font-medium text-brand-green-dark dark:bg-brand-green-dark/15 dark:text-brand-green">
                    {status}
                </div>
            )}

            {flash?.error && (
                <div className="mb-5 rounded-xl border border-red-500/20 bg-red-500/10 px-4 py-3 text-xs font-medium text-red-700 dark:text-red-300">
                    {flash.error}
                </div>
            )}

            <form onSubmit={submit} className="space-y-5">
                <div>
                    <label htmlFor="email" className="mb-2 block text-xs font-bold text-ink dark:text-ink-dark">
                        Correo electrónico
                    </label>
                    <div className="relative">
                        <Mail size={16} strokeWidth={1.7} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-muted/60 dark:text-ink-muted-dark/60" />
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value={data.email}
                            placeholder="tu@correo.com"
                            autoComplete="username"
                            autoFocus
                            onChange={(event) => setData('email', event.target.value)}
                            className="campo-input h-12 rounded-xl bg-surface-card pl-10 pr-4 text-[13px] dark:bg-surface-card-dark"
                        />
                    </div>
                    <InputError message={errors.email} className="mt-2" />
                </div>

                <div>
                    <label htmlFor="password" className="mb-2 block text-xs font-bold text-ink dark:text-ink-dark">
                        Contraseña
                    </label>
                    <div className="relative">
                        <LockKeyhole size={16} strokeWidth={1.7} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-muted/60 dark:text-ink-muted-dark/60" />
                        <input
                            id="password"
                            type={mostrarPassword ? 'text' : 'password'}
                            name="password"
                            value={data.password}
                            placeholder="Ingresa tu contraseña"
                            autoComplete="current-password"
                            onChange={(event) => setData('password', event.target.value)}
                            className="campo-input h-12 rounded-xl bg-surface-card pl-10 pr-11 text-[13px] dark:bg-surface-card-dark"
                        />
                        <button
                            type="button"
                            onClick={() => setMostrarPassword((actual) => !actual)}
                            className="absolute right-3 top-1/2 grid size-7 -translate-y-1/2 place-items-center rounded-lg text-ink-muted transition-colors hover:bg-black/[0.04] hover:text-ink dark:text-ink-muted-dark dark:hover:bg-white/[0.05] dark:hover:text-ink-dark"
                            aria-label={mostrarPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}
                        >
                            {mostrarPassword ? <EyeOff size={16} /> : <Eye size={16} />}
                        </button>
                    </div>
                    <InputError message={errors.password} className="mt-2" />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <label className="flex cursor-pointer items-center gap-2.5">
                        <Checkbox
                            name="remember"
                            checked={data.remember}
                            onChange={(event) => setData('remember', event.target.checked)}
                        />
                        <span className="text-xs text-ink-muted dark:text-ink-muted-dark">Recordarme</span>
                    </label>

                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            className="text-xs font-semibold text-brand-green-dark transition-colors hover:text-brand-green dark:text-brand-green"
                        >
                            ¿Olvidaste tu contraseña?
                        </Link>
                    )}
                </div>

                <button
                    type="submit"
                    disabled={processing}
                    className="group flex h-12 w-full items-center justify-center gap-3 rounded-xl bg-brand-green px-5 text-sm font-bold text-white shadow-lg shadow-brand-green/20 transition hover:-translate-y-0.5 hover:bg-brand-green-dark disabled:cursor-not-allowed disabled:opacity-60 dark:bg-brand-green dark:text-white"
                >
                    {processing ? (
                        <>
                            <span className="loading loading-spinner loading-sm" /> Ingresando…
                        </>
                    ) : (
                        <>
                            Iniciar sesión
                            <span className="grid size-7 place-items-center rounded-lg bg-white/12 transition-transform group-hover:translate-x-0.5 dark:bg-black/10">
                                <ArrowRight size={15} />
                            </span>
                        </>
                    )}
                </button>
            </form>

            <div className="my-6 flex items-center gap-3" aria-hidden="true">
                <span className="h-px flex-1 bg-surface-border dark:bg-surface-border-dark" />
                <span className="text-[11px] font-semibold uppercase tracking-[0.16em] text-ink-muted dark:text-ink-muted-dark">
                    o continúa con
                </span>
                <span className="h-px flex-1 bg-surface-border dark:bg-surface-border-dark" />
            </div>

            <a
                href={route('auth.google.redirect')}
                className="flex h-12 w-full items-center justify-center gap-3 rounded-xl border border-surface-border bg-white px-5 text-sm font-bold text-ink shadow-sm transition hover:-translate-y-0.5 hover:border-brand-green/40 hover:bg-brand-green-soft/40 dark:border-surface-border-dark dark:bg-surface-card-dark dark:text-ink-dark dark:hover:border-brand-green/40 dark:hover:bg-brand-green-dark/10"
            >
                <GoogleIcon />
                Continuar con Google
            </a>

            <div className="mt-7 flex items-center justify-center border-t border-surface-border pt-6 dark:border-surface-border-dark">
                <Link
                    href="/"
                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-muted transition-colors hover:text-ink dark:text-ink-muted-dark dark:hover:text-ink-dark"
                >
                    <ArrowLeft size={13} /> Volver al inicio
                </Link>
            </div>
        </GuestLayout>
    );
}
