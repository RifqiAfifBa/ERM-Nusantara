import { useForm, usePage } from '@inertiajs/react';
import GuestLayout from '../../Components/GuestLayout';
import DrawOutlineButton from '../../Components/DrawOutlineButton';
import Field from '../../Components/Field';
import PasswordInput from '../../Components/PasswordInput';
import {
    ActivityIcon,
    ArrowRightIcon,
    ClipboardCheckIcon,
    LockIcon,
    ShieldCheckIcon,
    StethoscopeIcon,
    UserIcon,
} from '../../Components/Icons';

export default function AdminLogin() {
    const { demo } = usePage().props;
    const form = useForm({
        username: '',
        password: '',
    });

    const submit = (event) => {
        event.preventDefault();
        form.post('/admin/login', {
            onFinish: () => form.reset('password'),
        });
    };

    const fillDemo = () => {
        form.setData({
            username: demo?.admin?.username ?? '',
            password: demo?.admin?.password ?? '',
        });
    };

    return (
        <GuestLayout
            title="Masuk Petugas"
            secondaryLink={{ href: '/pasien/login', label: 'Portal Pasien' }}
            maxWidth="max-w-6xl"
        >
            <div className="my-auto grid overflow-hidden rounded-[2rem] border border-white/80 bg-white shadow-dock lg:grid-cols-[1.05fr_0.95fr]">
                <section className="relative hidden overflow-hidden bg-clinical-dark p-8 text-white lg:flex lg:flex-col lg:justify-between xl:p-10">
                    <div className="absolute inset-0 opacity-30 medical-grid" aria-hidden="true" />
                    <div className="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-hygiene/30 blur-3xl" aria-hidden="true" />
                    <div className="absolute -bottom-24 -left-16 h-72 w-72 rounded-full bg-clinical/50 blur-3xl" aria-hidden="true" />

                    <div className="relative">
                        <span className="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-xs font-bold uppercase tracking-[0.14em] text-white/85">
                            <StethoscopeIcon size={16} />
                            Ruang Petugas
                        </span>
                        <h1 className="mt-7 max-w-md text-balance text-4xl font-extrabold leading-[1.12] tracking-tight xl:text-[2.8rem]">
                            Tenang dalam melayani,
                            <span className="text-hygiene-soft"> tepat dalam mencatat.</span>
                        </h1>
                        <p className="mt-4 max-w-md text-base leading-relaxed text-white/70">
                            Satu ruang kerja untuk pendaftaran, antrean, rekam medis SOAP, resep KFA,
                            hingga ekspor resume yang terverifikasi.
                        </p>
                    </div>

                    <div className="relative mt-8 space-y-3">
                        <div className="rounded-3xl border border-white/15 bg-white/10 p-5 backdrop-blur-xl">
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <p className="text-xs font-bold uppercase tracking-[0.14em] text-white/55">Antrean berikutnya</p>
                                    <p className="mt-2 text-4xl font-extrabold tracking-tight">A-01</p>
                                </div>
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-300/20 px-3 py-1.5 text-xs font-bold text-amber-100">
                                    <span className="h-1.5 w-1.5 rounded-full bg-amber-300" />
                                    Menunggu
                                </span>
                            </div>
                            <div className="mt-3 flex items-center gap-2 text-sm text-white/75">
                                <UserIcon size={17} />
                                Siti Rahmawati &middot; Poli Umum
                            </div>
                            <div className="mt-4 flex items-center gap-2 rounded-2xl bg-clinical-dark/50 px-3 py-2.5 text-xs font-semibold text-white/65">
                                <ActivityIcon size={16} className="text-hygiene-soft" />
                                Tanda vital siap diisi &middot; dr. Fajar Ramadhan
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <div className="rounded-2xl border border-white/10 bg-white/5 p-4">
                                <ShieldCheckIcon size={20} className="text-hygiene-soft" />
                                <p className="mt-2 text-sm font-bold">ePHI terlindungi</p>
                                <p className="mt-1 text-xs leading-relaxed text-white/55">Enkripsi AES-256 at-rest.</p>
                            </div>
                            <div className="rounded-2xl border border-white/10 bg-white/5 p-4">
                                <ClipboardCheckIcon size={20} className="text-hygiene-soft" />
                                <p className="mt-2 text-sm font-bold">Audit permanen</p>
                                <p className="mt-1 text-xs leading-relaxed text-white/55">Tidak dapat diubah atau dihapus.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section className="flex flex-col justify-center px-5 py-8 sm:px-8 lg:px-10 lg:py-12">
                    <div className="mx-auto w-full max-w-md">
                        <div className="flex items-center justify-between gap-3">
                            <span className="badge badge-progress">Portal Petugas</span>
                            <span className="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500">
                                <LockIcon size={14} /> Sesi aman
                            </span>
                        </div>

                        <h2 className="mt-6 text-3xl font-extrabold tracking-tight text-ink">
                            Masuk ruang kerja
                        </h2>
                        <p className="mt-2 text-sm leading-relaxed text-slate-600">
                            Gunakan akun staf yang diberikan administrator fasilitas.
                        </p>

                        <form onSubmit={submit} className="mt-7 space-y-5" noValidate>
                            <Field
                                label="Username"
                                htmlFor="username"
                                required
                                error={form.errors.username}
                            >
                                <div className="relative">
                                    <UserIcon
                                        size={19}
                                        className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                                    />
                                    <input
                                        id="username"
                                        name="username"
                                        type="text"
                                        value={form.data.username}
                                        onChange={(event) => form.setData('username', event.target.value)}
                                        placeholder="Masukkan username"
                                        autoComplete="username"
                                        autoFocus
                                        aria-invalid={form.errors.username ? true : undefined}
                                        className={`field-input pl-11 ${
                                            form.errors.username
                                                ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                                : ''
                                        }`}
                                    />
                                </div>
                            </Field>

                            <Field
                                label="Kata sandi"
                                htmlFor="password"
                                required
                                error={form.errors.password}
                            >
                                <PasswordInput
                                    id="password"
                                    value={form.data.password}
                                    onChange={(event) => form.setData('password', event.target.value)}
                                    error={Boolean(form.errors.password)}
                                    autoComplete="current-password"
                                />
                            </Field>

                            {form.errors.throttle ? (
                                <div className="rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-950" role="alert">
                                    {form.errors.throttle}
                                </div>
                            ) : null}

                            <DrawOutlineButton
                                type="submit"
                                loading={form.processing}
                                disabled={form.processing}
                                className="w-full"
                            >
                                Masuk ke dashboard
                                <ArrowRightIcon size={19} />
                            </DrawOutlineButton>
                        </form>

                        {demo?.admin ? (
                            <div className="mt-5 rounded-2xl border border-dashed border-hygiene/30 bg-hygiene-soft/45 p-4">
                                <div className="flex items-center justify-between gap-3">
                                    <div>
                                        <p className="text-xs font-extrabold uppercase tracking-[0.12em] text-hygiene-dark">
                                            Akun demonstrasi
                                        </p>
                                        <p className="mt-1 font-mono text-sm font-bold text-ink">
                                            {demo.admin.username} / {demo.admin.password}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={fillDemo}
                                        className="btn-ghost min-h-[44px] shrink-0 border border-hygiene/20 bg-white px-3 text-xs text-hygiene-dark"
                                    >
                                        Isi otomatis
                                    </button>
                                </div>
                            </div>
                        ) : null}

                        <div className="mt-7 flex flex-col gap-3 border-t border-line pt-5 text-sm">
                            <p className="text-slate-500">
                                Pasien atau keluarga?{' '}
                                <a href="/pasien/login" className="font-bold text-clinical underline decoration-clinical/30 underline-offset-4 hover:decoration-clinical">
                                    Masuk ke portal pasien
                                </a>
                            </p>
                            <p className="text-xs leading-relaxed text-slate-400">
                                Lupa kata sandi admin? Hubungi pengelola SIMRS untuk pemulihan akun.
                            </p>
                        </div>
                    </div>
                </section>
            </div>
        </GuestLayout>
    );
}
