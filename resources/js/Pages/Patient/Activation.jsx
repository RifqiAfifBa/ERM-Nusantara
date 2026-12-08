import { useForm } from '@inertiajs/react';
import DrawOutlineButton from '../../Components/DrawOutlineButton';
import Field from '../../Components/Field';
import GuestLayout from '../../Components/GuestLayout';
import PasswordInput from '../../Components/PasswordInput';
import {
    ArrowLeftIcon,
    ArrowRightIcon,
    CalendarIcon,
    CheckCircleIcon,
    FingerprintIcon,
    KeyIcon,
    LockIcon,
    ShieldCheckIcon,
} from '../../Components/Icons';

function StepBadge({ index, label, state }) {
    const isDone = state === 'done';
    const isActive = state === 'active';

    return (
        <div className="flex items-center gap-3">
            <span
                className={`grid h-10 w-10 shrink-0 place-items-center rounded-2xl text-sm font-extrabold ${
                    isDone
                        ? 'bg-success text-white'
                        : isActive
                          ? 'bg-clinical text-white'
                          : 'border border-slate-200 bg-white text-slate-400'
                }`}
            >
                {isDone ? <CheckCircleIcon size={20} /> : index}
            </span>
            <div className="min-w-0">
                <p className={`text-sm font-extrabold ${isActive || isDone ? 'text-ink' : 'text-slate-400'}`}>
                    {label}
                </p>
                <p className="text-xs text-slate-500">{isDone ? 'Selesai' : isActive ? 'Sedang diisi' : 'Berikutnya'}</p>
            </div>
        </div>
    );
}

export default function Activation({ verified = false, patientName = null, prefillNik = '' }) {
    const verifyForm = useForm({
        nik: prefillNik ?? '',
        birth_date: '',
    });

    const passwordForm = useForm({
        password: '',
        password_confirmation: '',
    });

    const submitVerification = (event) => {
        event.preventDefault();
        verifyForm.post('/pasien/aktivasi/verifikasi');
    };

    const submitPassword = (event) => {
        event.preventDefault();
        passwordForm.post('/pasien/aktivasi/simpan', {
            onFinish: () => passwordForm.reset('password', 'password_confirmation'),
        });
    };

    const today = new Date().toISOString().slice(0, 10);

    return (
        <GuestLayout
            title="Aktivasi Akun Pasien"
            secondaryLink={{ href: '/pasien/login', label: 'Kembali masuk' }}
            showTextScale
            maxWidth="max-w-5xl"
        >
            <div className="my-auto grid overflow-hidden rounded-[2rem] border border-white/80 bg-white shadow-dock lg:grid-cols-[0.78fr_1.22fr]">
                <aside className="relative overflow-hidden bg-gradient-to-b from-hygiene-dark to-clinical-dark p-6 text-white sm:p-8">
                    <div className="absolute inset-0 opacity-25 medical-grid" aria-hidden="true" />
                    <div className="absolute -right-16 top-16 h-56 w-56 rounded-full bg-hygiene/30 blur-3xl" aria-hidden="true" />

                    <div className="relative">
                        <span className="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-bold uppercase tracking-[0.14em] text-white/80">
                            <KeyIcon size={15} />
                            Aktivasi akun
                        </span>
                        <h1 className="mt-6 text-balance text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl">
                            Siapkan akses rekam medis Anda.
                        </h1>
                        <p className="mt-3 text-sm leading-relaxed text-white/65">
                            Kami mencocokkan NIK dan tanggal lahir dengan arsip rumah sakit. Setelah cocok,
                            Anda membuat kata sandi sendiri.
                        </p>

                        <div className="mt-8 space-y-4">
                            <StepBadge index="1" label="Verifikasi identitas" state={verified ? 'done' : 'active'} />
                            <div className="ml-5 h-6 border-l-2 border-dashed border-white/20" aria-hidden="true" />
                            <StepBadge index="2" label="Buat kata sandi" state={verified ? 'active' : 'pending'} />
                        </div>

                        <div className="mt-10 space-y-3 rounded-2xl border border-white/10 bg-white/[0.07] p-4">
                            <div className="flex items-start gap-2.5 text-xs leading-relaxed text-white/65">
                                <ShieldCheckIcon size={16} className="mt-0.5 shrink-0 text-hygiene-soft" />
                                Identitas tidak ditampilkan ke publik. Akses hanya melalui sesi yang terautentikasi.
                            </div>
                            <div className="flex items-start gap-2.5 text-xs leading-relaxed text-white/65">
                                <LockIcon size={16} className="mt-0.5 shrink-0 text-hygiene-soft" />
                                Kata sandi disimpan sebagai hash Bcrypt, bukan teks biasa.
                            </div>
                        </div>
                    </div>
                </aside>

                <section className="px-5 py-7 sm:px-8 lg:px-10 lg:py-9">
                    <div className="mx-auto w-full max-w-lg">
                        {verified ? (
                            <>
                                <div className="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                                    <span className="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white text-success shadow-sm">
                                        <CheckCircleIcon size={23} />
                                    </span>
                                    <div>
                                        <p className="text-sm font-extrabold text-emerald-950">Identitas terverifikasi</p>
                                        <p className="mt-0.5 text-sm text-emerald-800">{patientName}</p>
                                    </div>
                                </div>

                                <h2 className="mt-6 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                                    Buat kata sandi baru
                                </h2>
                                <p className="mt-2 text-sm leading-relaxed text-slate-600">
                                    Gunakan minimal 8 karakter yang menggabungkan huruf dan angka. Hindari tanggal lahir
                                    atau NIK.
                                </p>

                                <form onSubmit={submitPassword} className="mt-6 space-y-5" noValidate>
                                    <Field
                                        label="Kata sandi baru"
                                        htmlFor="password"
                                        required
                                        error={passwordForm.errors.password}
                                        hint="Minimal 8 karakter, mengandung huruf dan angka."
                                    >
                                        <PasswordInput
                                            id="password"
                                            value={passwordForm.data.password}
                                            onChange={(event) =>
                                                passwordForm.setData('password', event.target.value)
                                            }
                                            autoComplete="new-password"
                                            placeholder="Buat kata sandi"
                                            error={Boolean(passwordForm.errors.password)}
                                        />
                                    </Field>

                                    <Field
                                        label="Ulangi kata sandi"
                                        htmlFor="password_confirmation"
                                        required
                                        error={passwordForm.errors.password_confirmation}
                                    >
                                        <PasswordInput
                                            id="password_confirmation"
                                            value={passwordForm.data.password_confirmation}
                                            onChange={(event) =>
                                                passwordForm.setData('password_confirmation', event.target.value)
                                            }
                                            autoComplete="new-password"
                                            placeholder="Ketik ulang kata sandi"
                                            error={Boolean(passwordForm.errors.password_confirmation)}
                                        />
                                    </Field>

                                    {passwordForm.errors.nik ? (
                                        <div className="rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-950" role="alert">
                                            {passwordForm.errors.nik}
                                        </div>
                                    ) : null}

                                    <DrawOutlineButton
                                        type="submit"
                                        loading={passwordForm.processing}
                                        disabled={passwordForm.processing}
                                        className="w-full btn-patient"
                                    >
                                        Aktifkan akun
                                        <ArrowRightIcon size={20} />
                                    </DrawOutlineButton>
                                </form>
                            </>
                        ) : (
                            <>
                                <span className="badge badge-completed">Langkah 1 dari 2</span>
                                <h2 className="mt-5 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                                    Cocokkan identitas Anda
                                </h2>
                                <p className="mt-2 text-sm leading-relaxed text-slate-600">
                                    Masukkan NIK dan tanggal lahir yang tercatat saat pendaftaran di rumah sakit.
                                </p>

                                <form onSubmit={submitVerification} className="mt-6 space-y-5" noValidate>
                                    <Field
                                        label="NIK"
                                        htmlFor="nik"
                                        required
                                        error={verifyForm.errors.nik}
                                        hint="16 digit angka pada KTP."
                                    >
                                        <div className="relative">
                                            <FingerprintIcon
                                                size={20}
                                                className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                                            />
                                            <input
                                                id="nik"
                                                type="text"
                                                inputMode="numeric"
                                                value={verifyForm.data.nik}
                                                onChange={(event) =>
                                                    verifyForm.setData(
                                                        'nik',
                                                        event.target.value.replace(/\D/g, '').slice(0, 16),
                                                    )
                                                }
                                                placeholder="3171 xxxx xxxx xxxx"
                                                maxLength={16}
                                                autoComplete="username"
                                                autoFocus
                                                aria-invalid={verifyForm.errors.nik ? true : undefined}
                                                className={`field-input pl-11 font-mono tracking-wide ${
                                                    verifyForm.errors.nik
                                                        ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                                        : ''
                                                }`}
                                            />
                                        </div>
                                    </Field>

                                    <Field
                                        label="Tanggal lahir"
                                        htmlFor="birth_date"
                                        required
                                        error={verifyForm.errors.birth_date}
                                        hint="Sesuai tanggal lahir pada arsip pendaftaran."
                                    >
                                        <div className="relative">
                                            <CalendarIcon
                                                size={20}
                                                className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                                            />
                                            <input
                                                id="birth_date"
                                                type="date"
                                                value={verifyForm.data.birth_date}
                                                onChange={(event) =>
                                                    verifyForm.setData('birth_date', event.target.value)
                                                }
                                                max={today}
                                                aria-invalid={verifyForm.errors.birth_date ? true : undefined}
                                                className={`field-input pl-11 ${
                                                    verifyForm.errors.birth_date
                                                        ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                                        : ''
                                                }`}
                                            />
                                        </div>
                                    </Field>

                                    {verifyForm.errors.throttle ? (
                                        <div className="rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-950" role="alert">
                                            {verifyForm.errors.throttle}
                                        </div>
                                    ) : null}

                                    <DrawOutlineButton
                                        type="submit"
                                        loading={verifyForm.processing}
                                        disabled={verifyForm.processing}
                                        className="w-full btn-patient"
                                    >
                                        Verifikasi identitas
                                        <ArrowRightIcon size={20} />
                                    </DrawOutlineButton>
                                </form>

                                <div className="mt-6 flex flex-col gap-3 border-t border-line pt-5">
                                    <p className="text-xs leading-relaxed text-slate-500">
                                        Data tidak cocok? Hubungi petugas pendaftaran di rumah sakit dengan membawa KTP
                                        asli untuk memperbarui data identitas.
                                    </p>
                                    <a
                                        href="/pasien/login"
                                        className="inline-flex min-h-[44px] items-center gap-1.5 text-sm font-bold text-clinical"
                                    >
                                        <ArrowLeftIcon size={16} /> Kembali ke halaman masuk
                                    </a>
                                </div>
                            </>
                        )}
                    </div>
                </section>
            </div>
        </GuestLayout>
    );
}
