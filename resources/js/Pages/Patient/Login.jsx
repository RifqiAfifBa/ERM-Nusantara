import { useForm, usePage } from '@inertiajs/react';
import DrawOutlineButton from '../../Components/DrawOutlineButton';
import Field from '../../Components/Field';
import GuestLayout from '../../Components/GuestLayout';
import PasswordInput from '../../Components/PasswordInput';
import {
    ArrowRightIcon,
    CalendarIcon,
    CheckCircleIcon,
    FileTextIcon,
    FingerprintIcon,
    HeartIcon,
    KeyIcon,
    LockIcon,
    QrCodeIcon,
    ShieldCheckIcon,
} from '../../Components/Icons';

const steps = [
    {
        icon: FingerprintIcon,
        title: 'Masuk dengan NIK',
        copy: 'Gunakan NIK 16 digit yang terdaftar di rumah sakit.',
    },
    {
        icon: FileTextIcon,
        title: 'Lihat rekam medis Anda',
        copy: 'Riwayat kunjungan, diagnosis, dan resep tersaji lebih mudah dibaca.',
    },
    {
        icon: QrCodeIcon,
        title: 'Bawa paspor QR',
        copy: 'Verifikasi resume medis tetap aman saat dibutuhkan.',
    },
];

export default function PatientLogin() {
    const { demo } = usePage().props;
    const form = useForm({
        nik: '',
        password: '',
    });

    const submit = (event) => {
        event.preventDefault();
        form.post('/pasien/login', {
            onFinish: () => form.reset('password'),
        });
    };

    const handleNik = (event) => {
        form.setData('nik', event.target.value.replace(/\D/g, '').slice(0, 16));
    };

    const fillDemo = () => {
        form.setData({
            nik: demo?.patient?.nik ?? '',
            password: demo?.patient?.password ?? '',
        });
    };

    return (
        <GuestLayout
            title="Masuk Portal Pasien"
            secondaryLink={{ href: '/dokter/login', label: 'Portal Dokter' }}
            showTextScale
        >
            <div className="my-auto grid items-stretch overflow-hidden rounded-[2.2rem] border border-white/80 bg-white shadow-dock lg:grid-cols-[1fr_0.9fr]">
                <section className="relative overflow-hidden bg-gradient-to-br from-hygiene-dark via-clinical-dark to-ink p-6 text-white sm:p-8 lg:p-10">
                    <div className="absolute inset-0 opacity-25 medical-grid" aria-hidden="true" />
                    <div className="absolute -right-24 top-10 h-72 w-72 rounded-full bg-hygiene/30 blur-3xl" aria-hidden="true" />
                    <div className="absolute -bottom-20 -left-16 h-64 w-64 rounded-full bg-clinical/50 blur-3xl" aria-hidden="true" />

                    <div className="relative flex h-full flex-col">
                        <div>
                            <span className="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-xs font-bold uppercase tracking-[0.14em] text-white/80">
                                <HeartIcon size={15} />
                                Portal Pasien
                            </span>
                            <h1 className="mt-6 max-w-lg text-balance text-4xl font-extrabold leading-[1.12] tracking-tight sm:text-5xl">
                                Rekam medis Anda,
                                <span className="text-hygiene-soft"> lebih tenang dijangkau.</span>
                            </h1>
                            <p className="mt-4 max-w-md text-base leading-relaxed text-white/70">
                                Lihat antrean, riwayat kunjungan, resume medis, dan paspor QR dalam satu
                                tempat yang ramah untuk semua usia.
                            </p>
                        </div>

                        <div className="mt-8 grid gap-3 sm:grid-cols-3 lg:grid-cols-1">
                            {steps.map((step, index) => {
                                const Icon = step.icon;

                                return (
                                    <div
                                        key={step.title}
                                        className="flex items-start gap-3 rounded-2xl border border-white/10 bg-white/[0.07] p-3.5 backdrop-blur-sm"
                                    >
                                        <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/10 text-hygiene-soft">
                                            <Icon size={19} />
                                        </span>
                                        <div className="min-w-0">
                                            <p className="text-sm font-extrabold">
                                                <span className="mr-1.5 text-white/40">0{index + 1}</span>
                                                {step.title}
                                            </p>
                                            <p className="mt-0.5 text-xs leading-relaxed text-white/55">{step.copy}</p>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>

                        <div className="mt-auto hidden pt-8 lg:block">
                            <div className="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-semibold text-white/55">
                                <span className="inline-flex items-center gap-1.5">
                                    <LockIcon size={14} /> Data terenkripsi
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <ShieldCheckIcon size={14} /> Audit akses aktif
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <CalendarIcon size={14} /> 24/7
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <section className="flex flex-col justify-center px-5 py-8 sm:px-8 lg:px-10 lg:py-12">
                    <div className="mx-auto w-full max-w-md">
                        <div className="flex items-center justify-between gap-3">
                            <span className="badge badge-completed">Akses pasien</span>
                            <span className="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500">
                                <LockIcon size={14} /> Koneksi aman
                            </span>
                        </div>

                        <h2 className="mt-6 text-3xl font-extrabold tracking-tight text-ink">
                            Selamat datang kembali
                        </h2>
                        <p className="mt-2 text-sm leading-relaxed text-slate-600">
                            Masukkan NIK dan kata sandi yang sudah Anda buat saat aktivasi.
                        </p>

                        <form onSubmit={submit} className="mt-7 space-y-5" noValidate>
                            <Field
                                label="NIK"
                                htmlFor="nik"
                                required
                                error={form.errors.nik}
                                hint="16 digit angka sesuai Kartu Tanda Penduduk."
                            >
                                <div className="relative">
                                    <FingerprintIcon
                                        size={20}
                                        className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                                    />
                                    <input
                                        id="nik"
                                        name="nik"
                                        type="text"
                                        inputMode="numeric"
                                        value={form.data.nik}
                                        onChange={handleNik}
                                        placeholder="3171 xxxx xxxx xxxx"
                                        autoComplete="username"
                                        autoFocus
                                        maxLength={16}
                                        aria-invalid={form.errors.nik ? true : undefined}
                                        className={`field-input pl-11 font-mono tracking-wide ${
                                            form.errors.nik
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
                                className="w-full btn-patient"
                            >
                                Masuk ke portal
                                <ArrowRightIcon size={20} />
                            </DrawOutlineButton>
                        </form>

                        {demo?.patient ? (
                            <div className="mt-5 rounded-2xl border border-dashed border-clinical/25 bg-clinical-soft/50 p-4">
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <p className="text-xs font-extrabold uppercase tracking-[0.12em] text-clinical">
                                            Akun demonstrasi
                                        </p>
                                        <p className="mt-1 truncate font-mono text-sm font-bold text-ink">
                                            {demo.patient.nik}
                                        </p>
                                        <p className="text-xs text-slate-500">Kata sandi: {demo.patient.password}</p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={fillDemo}
                                        className="btn-ghost min-h-[44px] shrink-0 border border-clinical/20 bg-white px-3 text-xs text-clinical"
                                    >
                                        Isi otomatis
                                    </button>
                                </div>
                            </div>
                        ) : null}

                        <div className="mt-6 rounded-2xl border border-slate-200 bg-slate-50/80 p-4">
                            <div className="flex items-start gap-3">
                                <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-hygiene-dark shadow-sm">
                                    <KeyIcon size={19} />
                                </span>
                                <div>
                                    <p className="text-sm font-extrabold text-ink">Pertama kali masuk?</p>
                                    <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                        Aktifkan akun dengan NIK dan tanggal lahir, lalu buat kata sandi sendiri.
                                    </p>
                                    <a
                                        href="/pasien/aktivasi"
                                        className="mt-2 inline-flex min-h-[44px] items-center gap-1 text-sm font-bold text-clinical underline decoration-clinical/30 underline-offset-4 hover:decoration-clinical"
                                    >
                                        Aktivasi akun pasien <ArrowRightIcon size={15} />
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div className="mt-6 flex items-start gap-2 text-xs leading-relaxed text-slate-500">
                            <CheckCircleIcon size={15} className="mt-0.5 shrink-0 text-success" />
                            Jangan bagikan NIK atau kata sandi kepada siapa pun, termasuk yang mengaku petugas.
                        </div>
                    </div>
                </section>
            </div>
        </GuestLayout>
    );
}
