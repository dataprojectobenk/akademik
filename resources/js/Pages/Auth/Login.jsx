// resources/js/Pages/Auth/Login.jsx
import { Head, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { appUrl, assetUrl } from '../../lib/url';

function readStoredScheme() {
    try {
        const value = localStorage.getItem('color-scheme');
        return value === 'light' || value === 'dark' ? value : null;
    } catch {
        return null;
    }
}

function getSystemScheme() {
    if (typeof window === 'undefined' || !window.matchMedia) {
        return 'light';
    }
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

function applyScheme(storedScheme) {
    const effective = storedScheme ?? getSystemScheme();
    const meta = document.querySelector('meta[name="color-scheme"]');
    if (meta) {
        meta.content = storedScheme ?? 'light dark';
    }
    document.documentElement.classList.toggle('dark', effective === 'dark');
    return effective;
}

// Official Pesantren Mafatih logo assets are served via public/images/

function EyeIcon({ open }) {
    if (open) {
        return (
            <svg className="h-[18px] w-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth={1.7}
                    d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"
                />
            </svg>
        );
    }

    return (
        <svg className="h-[18px] w-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth={1.7}
                d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"
            />
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
    );
}

export default function Login({ lembaga = null, periodeAktif = null }) {
    const [showPassword, setShowPassword] = useState(false);
    const [renderedScheme, setRenderedScheme] = useState(() => {
        if (typeof document === 'undefined') {
            return 'light';
        }
        return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
    });

    const usernameInputRef = useRef(null);
    const passwordInputRef = useRef(null);

    const { data, setData, post, processing, errors, clearErrors, reset } = useForm({
        username: '',
        password: '',
        remember: false,
    });

    useEffect(() => {
        setRenderedScheme(applyScheme(readStoredScheme()));

        const media = window.matchMedia('(prefers-color-scheme: dark)');
        const onSystemChange = () => {
            setRenderedScheme(applyScheme(readStoredScheme()));
        };
        const onStorage = (event) => {
            if (event.key === 'color-scheme') {
                setRenderedScheme(applyScheme(readStoredScheme()));
            }
        };

        media.addEventListener('change', onSystemChange);
        window.addEventListener('storage', onStorage);
        return () => {
            media.removeEventListener('change', onSystemChange);
            window.removeEventListener('storage', onStorage);
        };
    }, []);

    const handleToggleTheme = () => {
        const target = renderedScheme === 'dark' ? 'light' : 'dark';
        const system = getSystemScheme();
        try {
            if (target === system) {
                localStorage.removeItem('color-scheme');
            } else {
                localStorage.setItem('color-scheme', target);
            }
        } catch {
            // Ignore storage errors
        }
        setRenderedScheme(applyScheme(target === system ? null : target));
    };

    const handleSubmit = (event) => {
        event.preventDefault();
        post(appUrl('/login'), {
            onFinish: () => reset('password'),
            onError: (validationErrors) => {
                if (validationErrors.username) {
                    usernameInputRef.current?.focus();
                } else if (validationErrors.password) {
                    passwordInputRef.current?.focus();
                }
            },
        });
    };

    const namaMahad = lembaga?.nama_mahad ?? 'Mafatih Purwakarta';
    const kotaMahad = lembaga?.kota ?? 'Purwakarta';
    const bobotLabel = lembaga
        ? `PTS ${lembaga.bobot_pts}% · UH ${lembaga.bobot_uh}% · PAS ${lembaga.bobot_pas}%`
        : 'PTS 30% · UH 40% · PAS 30%';
    const periodeLabel = periodeAktif?.tahun_ajaran
        ? `TA ${periodeAktif.tahun_ajaran} · Semester ${periodeAktif.semester}`
        : 'Sistem Akademik Internal';

    const formErrors = Array.from(new Set([errors.username, errors.password].filter(Boolean)));

    return (
        <>
            <Head title="Masuk Sistem Akademik" />

            <div className="min-h-screen bg-white text-slate-900 lg:grid lg:grid-cols-12 dark:bg-[#0B0F17] dark:text-slate-100">
                {/* Left Architectural Panel (Desktop) */}
                <aside
                    aria-label="Identitas Lembaga"
                    className="relative hidden overflow-hidden bg-[#0B1713] text-slate-100 lg:col-span-6 lg:flex lg:flex-col lg:justify-between lg:p-12 xl:col-span-7 xl:p-16"
                >
                    {/* Subtle architectural drafting lines & geometric seal watermark */}
                    <div
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-0"
                    >
                        <svg
                            className="h-full w-full text-emerald-100/[0.04]"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <defs>
                                <pattern
                                    id="mafatih-grid"
                                    width="64"
                                    height="64"
                                    patternUnits="userSpaceOnUse"
                                >
                                    <path
                                        d="M 64 0 L 0 0 0 64"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="0.75"
                                    />
                                </pattern>
                            </defs>
                            <rect width="100%" height="100%" fill="url(#mafatih-grid)" />
                        </svg>
                        <svg
                            viewBox="0 0 400 400"
                            fill="none"
                            className="absolute -right-24 -bottom-24 h-[460px] w-[460px] text-emerald-200/[0.045]"
                        >
                            <rect x="75" y="75" width="250" height="250" stroke="currentColor" strokeWidth="1.2" />
                            <rect
                                x="75"
                                y="75"
                                width="250"
                                height="250"
                                transform="rotate(45 200 200)"
                                stroke="currentColor"
                                strokeWidth="1.2"
                            />
                            <circle cx="200" cy="200" r="105" stroke="currentColor" strokeWidth="1" />
                            <circle cx="200" cy="200" r="62" stroke="currentColor" strokeWidth="1" />
                        </svg>
                    </div>

                    {/* Top Institutional Header */}
                    <div className="relative z-10 flex items-center gap-4">
                        <img
                            src={assetUrl('/images/logo-mafatih-white.svg')}
                            alt="Logo Pesantren Mafatih"
                            width="40"
                            height="70"
                            className="h-14 w-auto shrink-0 object-contain"
                        />
                        <div>
                            <p className="text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-300/85">
                                Ma&apos;had {namaMahad}
                            </p>
                            <p className="mt-0.5 text-sm font-medium text-slate-200">
                                Sistem Informasi Akademik &amp; Manajemen Pesantren
                            </p>
                        </div>
                    </div>

                    {/* Middle Editorial Statement */}
                    <div className="relative z-10 my-auto max-w-xl py-12">
                        <div className="inline-flex items-center gap-2.5 border-l-2 border-emerald-400/70 pl-3.5">
                            <span className="font-mono text-xs uppercase tracking-[0.12em] text-emerald-300/90">
                                {periodeLabel}
                            </span>
                        </div>

                        <p className="mt-6 text-3xl font-semibold leading-[1.2] tracking-[-0.025em] text-white xl:text-[2.35rem]">
                            Tata Kelola Penilaian &amp; Penerbitan Rapor Santri.
                        </p>

                        <p className="mt-4 text-sm leading-relaxed text-slate-300/85 xl:text-[15px]">
                            Portal kerja terpusat bagi staf tata usaha, wali kelas, dan dewan asatidz untuk
                            pengolahan leger nilai akademik, evaluasi ketuntasan KKM, catatan pembinaan,
                            dan pengesahan rapor resmi.
                        </p>
                    </div>

                    {/* Bottom Institutional Specification Ledger */}
                    <div className="relative z-10 border-t border-white/10 pt-6">
                        <dl className="grid grid-cols-3 gap-6">
                            <div>
                                <dt className="text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">
                                    Jenjang
                                </dt>
                                <dd className="mt-1 text-xs font-medium text-slate-100">
                                    Wustha &amp; Ulya
                                </dd>
                            </div>
                            <div>
                                <dt className="text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">
                                    Bobot Penilaian
                                </dt>
                                <dd className="mt-1 font-mono text-xs font-medium tabular-nums text-slate-100">
                                    {bobotLabel}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">
                                    Lokasi
                                </dt>
                                <dd className="mt-1 text-xs font-medium text-slate-100">
                                    {kotaMahad}, Jawa Barat
                                </dd>
                            </div>
                        </dl>
                    </div>
                </aside>

                {/* Right Authentication Surface */}
                <div className="flex min-h-screen flex-col justify-between bg-white px-6 py-6 sm:px-12 sm:py-8 lg:col-span-6 lg:px-14 xl:col-span-5 xl:px-16 dark:bg-[#0B0F17]">
                    {/* Top Utility Header */}
                    <header className="flex items-center justify-between gap-4">
                        {/* Mobile institutional mark */}
                        <div className="flex items-center gap-3 lg:hidden">
                            <img
                                src={assetUrl('/images/logo-mafatih-mark.svg')}
                                alt="Logo Pesantren Mafatih"
                                width="28"
                                height="38"
                                className="h-9 w-auto shrink-0 object-contain dark:hidden"
                            />
                            <img
                                src={assetUrl('/images/logo-mafatih-mark-white.png')}
                                alt="Logo Pesantren Mafatih"
                                width="28"
                                height="38"
                                className="hidden h-9 w-auto shrink-0 object-contain dark:block"
                            />
                            <div>
                                <p className="text-sm font-semibold tracking-tight text-slate-900 dark:text-white">
                                    Ma&apos;had {namaMahad}
                                </p>
                                <p className="text-[11px] text-slate-500 dark:text-slate-400">
                                    {periodeLabel}
                                </p>
                            </div>
                        </div>

                        {/* Desktop subtle status indicator */}
                        <div className="hidden items-center gap-2 lg:flex">
                            <span className="h-1.5 w-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true" />
                            <span className="text-xs font-medium text-slate-500 dark:text-slate-400">
                                Akses Internal Terotorisasi
                            </span>
                        </div>

                        <button
                            type="button"
                            onClick={handleToggleTheme}
                            aria-label={renderedScheme === 'dark' ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'}
                            className="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B1713] dark:border-slate-800 dark:bg-[#111827] dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white dark:focus-visible:outline-emerald-400"
                        >
                            {renderedScheme === 'dark' ? (
                                <>
                                    <svg className="h-4 w-4 text-amber-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                        <path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" />
                                    </svg>
                                    <span className="hidden sm:inline">Mode Terang</span>
                                </>
                            ) : (
                                <>
                                    <svg className="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                                    </svg>
                                    <span className="hidden sm:inline">Mode Gelap</span>
                                </>
                            )}
                        </button>
                    </header>

                    {/* Centered Sign-In Form */}
                    <main className="mx-auto my-auto w-full max-w-[380px] py-10">
                        <div>
                            <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">
                                Portal Akademik &amp; E-Rapor
                            </p>
                            <h1
                                id="login-heading"
                                className="mt-2 text-2xl font-semibold tracking-[-0.02em] text-slate-900 sm:text-[1.65rem] dark:text-white"
                            >
                                Masuk ke Sistem
                            </h1>
                            <p className="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                                Gunakan username dan kata sandi akun staf tata usaha, wali kelas, atau asatidz.
                            </p>
                        </div>

                        {formErrors.length > 0 && (
                            <div
                                id="login-error-banner"
                                role="alert"
                                aria-live="assertive"
                                className="mt-6 flex items-start gap-2.5 rounded-lg border border-rose-200 bg-rose-50/80 px-3.5 py-3 text-xs leading-relaxed text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/35 dark:text-rose-200"
                            >
                                <svg
                                    className="mt-0.5 h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth={1.8}
                                        d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"
                                    />
                                </svg>
                                <div className="space-y-1">
                                    {formErrors.map((msg) => (
                                        <p key={msg}>{msg}</p>
                                    ))}
                                </div>
                            </div>
                        )}

                        <form
                            action={appUrl('/login')}
                            method="POST"
                            onSubmit={handleSubmit}
                            aria-labelledby="login-heading"
                            className="mt-7 space-y-5"
                        >
                            <div>
                                <label
                                    htmlFor="internal-username"
                                    className="block text-[13px] font-medium text-slate-800 dark:text-slate-200"
                                >
                                    Username
                                </label>
                                <input
                                    ref={usernameInputRef}
                                    id="internal-username"
                                    name="username"
                                    type="text"
                                    autoComplete="username"
                                    autoCorrect="off"
                                    autoCapitalize="none"
                                    spellCheck={false}
                                    enterKeyHint="next"
                                    required
                                    value={data.username}
                                    onChange={(e) => {
                                        setData('username', e.target.value);
                                        if (errors.username) {
                                            clearErrors('username');
                                        }
                                    }}
                                    aria-invalid={Boolean(errors.username)}
                                    aria-describedby={formErrors.length > 0 && errors.username ? 'login-error-banner' : undefined}
                                    placeholder="Masukkan username"
                                    className="mt-1.5 min-h-12 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-base text-slate-900 placeholder:text-slate-400 transition-colors focus:border-[#0B1713] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B1713] dark:border-slate-700 dark:bg-[#111827] dark:text-white dark:placeholder:text-slate-500 dark:focus:border-emerald-400 dark:focus-visible:outline-emerald-400"
                                />
                            </div>

                            <div>
                                <label
                                    htmlFor="internal-password"
                                    className="block text-[13px] font-medium text-slate-800 dark:text-slate-200"
                                >
                                    Kata Sandi
                                </label>
                                <div className="relative mt-1.5">
                                    <input
                                        ref={passwordInputRef}
                                        id="internal-password"
                                        name="password"
                                        type={showPassword ? 'text' : 'password'}
                                        autoComplete="current-password"
                                        enterKeyHint="done"
                                        required
                                        value={data.password}
                                        onChange={(e) => {
                                            setData('password', e.target.value);
                                            if (errors.password) {
                                                clearErrors('password');
                                            }
                                        }}
                                        aria-invalid={Boolean(errors.password)}
                                        aria-describedby={formErrors.length > 0 && errors.password ? 'login-error-banner' : undefined}
                                        placeholder="Masukkan kata sandi"
                                        className="min-h-12 w-full rounded-lg border border-slate-300 bg-white pr-12 pl-3.5 text-base text-slate-900 placeholder:text-slate-400 transition-colors focus:border-[#0B1713] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B1713] dark:border-slate-700 dark:bg-[#111827] dark:text-white dark:placeholder:text-slate-500 dark:focus:border-emerald-400 dark:focus-visible:outline-emerald-400"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword((prev) => !prev)}
                                        aria-pressed={showPassword}
                                        aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                                        className="absolute inset-y-0 right-0 flex min-w-11 items-center justify-center rounded-r-lg text-slate-400 transition-colors hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#0B1713] dark:text-slate-400 dark:hover:text-slate-200 dark:focus-visible:outline-emerald-400"
                                    >
                                        <EyeIcon open={showPassword} />
                                    </button>
                                </div>
                            </div>

                            <div className="flex items-center gap-2.5 pt-0.5">
                                <input
                                    id="internal-remember"
                                    name="remember"
                                    type="checkbox"
                                    checked={data.remember}
                                    onChange={(e) => setData('remember', e.target.checked)}
                                    className="h-4 w-4 rounded border-slate-300 accent-[#0B1713] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B1713] dark:border-slate-700 dark:accent-emerald-500 dark:focus-visible:outline-emerald-400"
                                />
                                <label
                                    htmlFor="internal-remember"
                                    className="cursor-pointer select-none py-1 text-[13px] text-slate-600 dark:text-slate-400"
                                >
                                    Ingat sesi masuk di perangkat ini
                                </label>
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-[#0B1713] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#142821] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B1713] disabled:cursor-not-allowed disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400 dark:focus-visible:outline-emerald-400"
                            >
                                <span>{processing ? 'Memverifikasi...' : 'Masuk ke Sistem'}</span>
                                {!processing && (
                                    <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                    </svg>
                                )}
                            </button>
                        </form>
                    </main>

                    {/* Footer Assistance Note */}
                    <footer className="mx-auto w-full max-w-[380px] border-t border-slate-200/80 pt-4 text-center lg:mx-0 lg:max-w-none lg:text-left dark:border-slate-800/80">
                        <p className="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            Kendala akses atau pemulihan kata sandi ditangani oleh Bagian Tata Usaha Ma&apos;had {namaMahad}.
                        </p>
                    </footer>
                </div>
            </div>
        </>
    );
}
