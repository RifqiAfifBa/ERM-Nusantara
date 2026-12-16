import { router, useForm } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import DrawOutlineButton from '../../Components/DrawOutlineButton';
import Field from '../../Components/Field';
import {
    AlertTriangleIcon,
    CalendarIcon,
    CheckCircleIcon,
    FingerprintIcon,
    HeartIcon,
    HistoryIcon,
    KeyIcon,
    LockIcon,
    LogoutIcon,
    PhoneIcon,
    ShieldCheckIcon,
    UserIcon,
} from '../../Components/Icons';
import Modal from '../../Components/Modal';
import PageHeader from '../../Components/PageHeader';
import PasswordInput from '../../Components/PasswordInput';
import PatientLayout from '../../Components/PatientLayout';
import SectionCard from '../../Components/SectionCard';
import TextScaleControl from '../../Components/TextScaleControl';
import { formatDate, initials } from '../../lib/format';

export default function PatientProfile({ profile, stats }) {
    const contactForm = useForm({
        phone_number: profile?.phone_number ?? '',
        allergy_notes: profile?.allergy_notes ?? '',
    });

    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const [isLogoutDialogOpen, setIsLogoutDialogOpen] = useState(false);
    const [isLoggingOut, setIsLoggingOut] = useState(false);

    const closeLogoutDialog = useCallback(() => {
        if (!isLoggingOut) {
            setIsLogoutDialogOpen(false);
        }
    }, [isLoggingOut]);

    const confirmLogout = () => {
        router.post('/logout', {}, {
            onStart: () => setIsLoggingOut(true),
            onFinish: () => setIsLoggingOut(false),
        });
    };

    const submitContact = (event) => {
        event.preventDefault();
        contactForm.put('/pasien/profil', { preserveScroll: true });
    };

    const submitPassword = (event) => {
        event.preventDefault();
        passwordForm.put('/pasien/profil/password', {
            preserveScroll: true,
            onFinish: () => passwordForm.reset('current_password', 'password', 'password_confirmation'),
        });
    };

    return (
        <PatientLayout title="Profil Saya" active="profile">
            <PageHeader
                eyebrow="Identitas & preferensi"
                title="Profil saya"
                description="Periksa identitas, perbarui kontak, atur ukuran teks, dan jaga keamanan kata sandi portal."
            />

            <div className="mt-6 grid gap-5 lg:grid-cols-[0.9fr_1.1fr]">
                <div className="space-y-5">
                    <section className="app-card overflow-hidden">
                        <div className="relative overflow-hidden bg-gradient-to-br from-clinical-dark via-clinical to-hygiene-dark p-5 text-white">
                            <div className="medical-grid pointer-events-none absolute inset-0 opacity-20" aria-hidden="true" />
                            <div className="relative flex items-start gap-4">
                                <span className="grid h-16 w-16 shrink-0 place-items-center rounded-3xl bg-white/15 text-xl font-extrabold ring-1 ring-white/25">
                                    {initials(profile?.full_name)}
                                </span>
                                <div className="min-w-0">
                                    <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.18em] text-white/55">
                                        Pasien terdaftar
                                    </p>
                                    <h2 className="mt-1 text-xl font-extrabold tracking-tight">{profile?.full_name}</h2>
                                    <p className="mt-1 font-mono text-xs text-white/65">NIK {profile?.nik}</p>
                                    <p className="mt-0.5 text-xs text-white/65">
                                        {profile?.age !== null ? `${profile.age} tahun · ` : ''}
                                        lahir {formatDate(profile?.birth_date, 'short')}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <dl className="divide-y divide-line px-4 sm:px-5">
                            <div className="flex items-center justify-between gap-3 py-3">
                                <dt className="flex items-center gap-2 text-xs font-bold text-slate-500">
                                    <FingerprintIcon size={15} /> NIK
                                </dt>
                                <dd className="font-mono text-xs font-semibold text-slate-700">{profile?.nik}</dd>
                            </div>
                            <div className="flex items-center justify-between gap-3 py-3">
                                <dt className="flex items-center gap-2 text-xs font-bold text-slate-500">
                                    <CalendarIcon size={15} /> Tanggal lahir
                                </dt>
                                <dd className="text-sm font-semibold text-slate-700">{formatDate(profile?.birth_date)}</dd>
                            </div>
                            <div className="flex items-center justify-between gap-3 py-3">
                                <dt className="flex items-center gap-2 text-xs font-bold text-slate-500">
                                    <HistoryIcon size={15} /> Bergabung
                                </dt>
                                <dd className="text-sm font-semibold text-slate-700">{formatDate(profile?.member_since, 'month')}</dd>
                            </div>
                        </dl>

                        <div className="grid grid-cols-2 gap-2 border-t border-line bg-slate-50/70 p-4">
                            <div className="rounded-xl bg-white p-3 text-center">
                                <p className="text-2xl font-extrabold text-ink">{stats?.totalVisits ?? 0}</p>
                                <p className="mt-0.5 text-[0.65rem] font-bold uppercase tracking-[0.1em] text-slate-500">Kunjungan</p>
                            </div>
                            <div className="rounded-xl bg-white p-3 text-center">
                                <p className="text-2xl font-extrabold text-ink">{stats?.totalAppointments ?? 0}</p>
                                <p className="mt-0.5 text-[0.65rem] font-bold uppercase tracking-[0.1em] text-slate-500">Antrean</p>
                            </div>
                        </div>
                    </section>

                    <section className="app-card p-4 sm:p-5">
                        <div className="flex items-start gap-3">
                            <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-hygiene-soft text-hygiene-dark">
                                <UserIcon size={19} />
                            </span>
                            <div>
                                <h2 className="text-base font-extrabold text-ink">Ukuran teks portal</h2>
                                <p className="mt-0.5 text-xs leading-relaxed text-slate-500">
                                    Perbesar tulisan hingga 200% agar lebih nyaman dibaca. Pilihan tersimpan di perangkat ini.
                                </p>
                            </div>
                        </div>
                        <div className="mt-3">
                            <TextScaleControl />
                        </div>
                    </section>

                    <div className="flex items-start gap-2.5 rounded-2xl border border-slate-200 bg-white p-4 text-xs leading-relaxed text-slate-500">
                        <LockIcon size={17} className="mt-0.5 shrink-0 text-slate-400" />
                        Nama, NIK, dan tanggal lahir hanya dapat diubah oleh petugas pendaftaran dengan verifikasi identitas.
                    </div>

                    <section className="app-card p-4 sm:p-5">
                        <div className="flex items-start gap-3">
                            <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-red-50 text-red-700">
                                <LogoutIcon size={19} />
                            </span>
                            <div>
                                <h2 className="text-base font-extrabold text-ink">Keluar dari portal</h2>
                                <p className="mt-0.5 text-xs leading-relaxed text-slate-500">
                                    Akhiri sesi di perangkat ini. Selalu keluar setelah memakai perangkat bersama atau komputer umum.
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            onClick={() => setIsLogoutDialogOpen(true)}
                            className="btn-danger mt-4 w-full"
                        >
                            <LogoutIcon size={18} />
                            Keluar
                        </button>
                    </section>
                </div>

                <div className="space-y-5">
                    <SectionCard
                        title="Kontak & catatan alergi"
                        description="Nomor WhatsApp dipakai rumah sakit untuk mengingatkan jadwal kontrol."
                        icon={PhoneIcon}
                    >
                        <form onSubmit={submitContact} className="space-y-5" noValidate>
                            <Field
                                label="Nomor WhatsApp"
                                htmlFor="phone_number"
                                required
                                error={contactForm.errors.phone_number}
                                hint="Contoh: 081234567890"
                            >
                                <div className="relative">
                                    <PhoneIcon size={19} className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
                                    <input
                                        id="phone_number"
                                        type="tel"
                                        inputMode="tel"
                                        value={contactForm.data.phone_number}
                                        onChange={(event) => contactForm.setData('phone_number', event.target.value)}
                                        autoComplete="tel"
                                        aria-invalid={contactForm.errors.phone_number ? true : undefined}
                                        className={`field-input pl-11 ${
                                            contactForm.errors.phone_number ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : ''
                                        }`}
                                    />
                                </div>
                            </Field>

                            <Field
                                label="Catatan alergi"
                                htmlFor="allergy_notes"
                                error={contactForm.errors.allergy_notes}
                                hint="Tuliskan alergi obat, makanan, atau bahan lain. Kosongkan bila tidak ada."
                            >
                                <textarea
                                    id="allergy_notes"
                                    rows={4}
                                    value={contactForm.data.allergy_notes}
                                    onChange={(event) => contactForm.setData('allergy_notes', event.target.value)}
                                    placeholder="Contoh: Alergi amoksisilin, riwayat ruam setelah minum obat."
                                    aria-invalid={contactForm.errors.allergy_notes ? true : undefined}
                                    className={`field-textarea ${
                                        contactForm.errors.allergy_notes ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : ''
                                    }`}
                                />
                            </Field>

                            {contactForm.hasErrors ? (
                                <div className="flex items-start gap-2 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
                                    <AlertTriangleIcon size={18} className="mt-0.5 shrink-0" />
                                    Periksa kembali data kontak yang ditandai.
                                </div>
                            ) : null}

                            <div className="flex justify-end border-t border-line pt-5">
                                <DrawOutlineButton
                                    type="submit"
                                    loading={contactForm.processing}
                                    disabled={contactForm.processing}
                                >
                                    <CheckCircleIcon size={18} />
                                    Simpan perubahan
                                </DrawOutlineButton>
                            </div>
                        </form>
                    </SectionCard>

                    <SectionCard
                        title="Kata sandi portal"
                        description="Gunakan kata sandi unik yang tidak dipakai di layanan lain."
                        icon={KeyIcon}
                    >
                        <form onSubmit={submitPassword} className="space-y-5" noValidate>
                            <Field
                                label="Kata sandi saat ini"
                                htmlFor="current_password"
                                required
                                error={passwordForm.errors.current_password}
                            >
                                <PasswordInput
                                    id="current_password"
                                    value={passwordForm.data.current_password}
                                    onChange={(event) => passwordForm.setData('current_password', event.target.value)}
                                    placeholder="Kata sandi saat ini"
                                    error={Boolean(passwordForm.errors.current_password)}
                                />
                            </Field>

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
                                    onChange={(event) => passwordForm.setData('password', event.target.value)}
                                    placeholder="Kata sandi baru"
                                    autoComplete="new-password"
                                    error={Boolean(passwordForm.errors.password)}
                                />
                            </Field>

                            <Field
                                label="Ulangi kata sandi baru"
                                htmlFor="password_confirmation"
                                required
                                error={passwordForm.errors.password_confirmation}
                            >
                                <PasswordInput
                                    id="password_confirmation"
                                    value={passwordForm.data.password_confirmation}
                                    onChange={(event) => passwordForm.setData('password_confirmation', event.target.value)}
                                    placeholder="Ketik ulang kata sandi baru"
                                    autoComplete="new-password"
                                    error={Boolean(passwordForm.errors.password_confirmation)}
                                />
                            </Field>

                            {passwordForm.hasErrors ? (
                                <div className="flex items-start gap-2 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
                                    <AlertTriangleIcon size={18} className="mt-0.5 shrink-0" />
                                    Periksa kembali kata sandi yang ditandai.
                                </div>
                            ) : null}

                            <div className="flex justify-end border-t border-line pt-5">
                                <DrawOutlineButton
                                    type="submit"
                                    loading={passwordForm.processing}
                                    disabled={passwordForm.processing}
                                >
                                    <ShieldCheckIcon size={18} />
                                    Perbarui kata sandi
                                </DrawOutlineButton>
                            </div>
                        </form>
                    </SectionCard>

                    {profile?.allergy_notes ? (
                        <div className="flex items-start gap-2.5 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-xs leading-relaxed text-amber-950">
                            <HeartIcon size={17} className="mt-0.5 shrink-0 text-warning" />
                            Catatan alergi Anda akan ditampilkan kepada dokter saat membuka formulir rekam medis.
                        </div>
                    ) : null}
                </div>
            </div>

            <Modal
                open={isLogoutDialogOpen}
                onClose={closeLogoutDialog}
                title="Keluar dari portal?"
                description="Anda perlu masuk kembali dengan NIK dan kata sandi untuk membuka portal pasien."
                size="sm"
            >
                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        onClick={closeLogoutDialog}
                        disabled={isLoggingOut}
                        className="btn-secondary"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        onClick={confirmLogout}
                        disabled={isLoggingOut}
                        className="btn-danger"
                    >
                        <LogoutIcon size={18} />
                        {isLoggingOut ? 'Memproses…' : 'Ya, keluar'}
                    </button>
                </div>
            </Modal>
        </PatientLayout>
    );
}
