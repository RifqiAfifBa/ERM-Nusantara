import { useForm } from '@inertiajs/react';
import AdminLayout from '../../Components/AdminLayout';
import DrawOutlineButton from '../../Components/DrawOutlineButton';
import Field from '../../Components/Field';
import {
    AlertTriangleIcon,
    CheckCircleIcon,
    ClockIcon,
    KeyIcon,
    LockIcon,
    MailIcon,
    MapPinIcon,
    PhoneIcon,
    ShieldCheckIcon,
    UserIcon,
} from '../../Components/Icons';
import PageHeader from '../../Components/PageHeader';
import PasswordInput from '../../Components/PasswordInput';
import SectionCard from '../../Components/SectionCard';
import { formatDateTime } from '../../lib/format';

const securityLabels = {
    session_driver: 'Driver sesi',
    cache_store: 'Penyimpanan cache',
    queue_connection: 'Koneksi antrean',
    audit_mode: 'Mode audit',
    encryption: 'Enkripsi data',
};

export default function Settings({ profile, facility, security }) {
    const profileForm = useForm({
        full_name: profile?.full_name ?? '',
        username: profile?.username ?? '',
    });

    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submitProfile = (event) => {
        event.preventDefault();
        profileForm.put('/admin/pengaturan/profil', { preserveScroll: true });
    };

    const submitPassword = (event) => {
        event.preventDefault();
        passwordForm.put('/admin/pengaturan/password', {
            preserveScroll: true,
            onFinish: () => passwordForm.reset('current_password', 'password', 'password_confirmation'),
        });
    };

    return (
        <AdminLayout title="Pengaturan" active="settings">
            <PageHeader
                eyebrow="Akun & Fasilitas"
                title="Pengaturan ruang petugas"
                description="Kelola identitas akun admin, keamanan kata sandi, dan tinjau konfigurasi operasional fasilitas."
            />

            <div className="mt-6 grid gap-5 lg:grid-cols-2">
                <SectionCard
                    title="Profil admin"
                    description="Nama dan username tampil pada audit trail serta header ruang petugas."
                    icon={UserIcon}
                >
                    <form onSubmit={submitProfile} className="space-y-5" noValidate>
                        <Field
                            label="Nama lengkap"
                            htmlFor="full_name"
                            required
                            error={profileForm.errors.full_name}
                        >
                            <input
                                id="full_name"
                                type="text"
                                value={profileForm.data.full_name}
                                onChange={(event) => profileForm.setData('full_name', event.target.value)}
                                autoComplete="name"
                                className={`field-input ${
                                    profileForm.errors.full_name ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : ''
                                }`}
                                aria-invalid={profileForm.errors.full_name ? true : undefined}
                            />
                        </Field>

                        <Field
                            label="Username"
                            htmlFor="username"
                            required
                            error={profileForm.errors.username}
                            hint="Gunakan huruf, angka, tanda hubung, atau garis bawah."
                        >
                            <input
                                id="username"
                                type="text"
                                value={profileForm.data.username}
                                onChange={(event) => profileForm.setData('username', event.target.value)}
                                autoComplete="username"
                                className={`field-input font-mono ${
                                    profileForm.errors.username ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : ''
                                }`}
                                aria-invalid={profileForm.errors.username ? true : undefined}
                            />
                        </Field>

                        <div className="flex flex-col gap-2 rounded-2xl bg-slate-50 px-4 py-3 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                            <span>Terakhir diperbarui</span>
                            <span className="font-bold text-slate-700">{formatDateTime(profile?.last_updated)}</span>
                        </div>

                        {profileForm.hasErrors ? (
                            <div className="flex items-start gap-2 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
                                <AlertTriangleIcon size={18} className="mt-0.5 shrink-0" />
                                Periksa kembali data profil yang ditandai.
                            </div>
                        ) : null}

                        <div className="flex justify-end border-t border-line pt-5">
                            <DrawOutlineButton
                                type="submit"
                                loading={profileForm.processing}
                                disabled={profileForm.processing}
                            >
                                <CheckCircleIcon size={18} />
                                Simpan profil
                            </DrawOutlineButton>
                        </div>
                    </form>
                </SectionCard>

                <SectionCard
                    title="Kata sandi admin"
                    description="Ganti kata sandi secara berkala dan jangan bagikan akses petugas."
                    icon={LockIcon}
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
                                placeholder="Masukkan kata sandi saat ini"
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
                                placeholder="Buat kata sandi baru"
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
                                <KeyIcon size={18} />
                                Perbarui kata sandi
                            </DrawOutlineButton>
                        </div>
                    </form>
                </SectionCard>
            </div>

            <div className="mt-5 grid gap-5 lg:grid-cols-[1.15fr_0.85fr]">
                <SectionCard
                    title="Identitas fasilitas"
                    description="Informasi ini tercetak pada resume medis dan halaman verifikasi publik."
                    icon={ShieldCheckIcon}
                >
                    <div className="rounded-2xl border border-clinical/15 bg-gradient-to-br from-clinical-soft/70 to-white p-5">
                        <p className="eyebrow">Fasilitas kesehatan</p>
                        <h3 className="mt-2 text-xl font-extrabold tracking-tight text-ink">{facility?.name}</h3>
                        <p className="mt-1 text-sm text-slate-600">{facility?.tagline}</p>

                        <dl className="mt-5 grid gap-3 text-sm sm:grid-cols-2">
                            <div className="flex items-start gap-2.5 rounded-xl bg-white/80 p-3">
                                <MapPinIcon size={17} className="mt-0.5 shrink-0 text-clinical" />
                                <div>
                                    <dt className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">
                                        Alamat
                                    </dt>
                                    <dd className="mt-0.5 leading-relaxed text-slate-700">{facility?.address}</dd>
                                </div>
                            </div>
                            <div className="space-y-3">
                                <div className="flex items-start gap-2.5 rounded-xl bg-white/80 p-3">
                                    <PhoneIcon size={17} className="mt-0.5 shrink-0 text-clinical" />
                                    <div>
                                        <dt className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">
                                            Telepon
                                        </dt>
                                        <dd className="mt-0.5 text-slate-700">{facility?.phone}</dd>
                                    </div>
                                </div>
                                <div className="flex items-start gap-2.5 rounded-xl bg-white/80 p-3">
                                    <MailIcon size={17} className="mt-0.5 shrink-0 text-clinical" />
                                    <div>
                                        <dt className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">
                                            Surel
                                        </dt>
                                        <dd className="mt-0.5 break-all text-slate-700">{facility?.email}</dd>
                                    </div>
                                </div>
                            </div>
                        </dl>

                        <div className="mt-4 flex flex-wrap items-center gap-2 text-xs">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 font-bold text-slate-600 ring-1 ring-inset ring-slate-200">
                                <ShieldCheckIcon size={14} /> Kode fasilitas {facility?.facility_code}
                            </span>
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 font-bold text-slate-600 ring-1 ring-inset ring-slate-200">
                                <MapPinIcon size={14} /> {facility?.city}
                            </span>
                        </div>
                    </div>

                    <p className="mt-4 flex items-start gap-2 text-xs leading-relaxed text-slate-500">
                        <LockIcon size={15} className="mt-0.5 shrink-0" />
                        Identitas fasilitas bersifat konfigurasi sistem. Hubungi pengelola aplikasi untuk mengubah data ini.
                    </p>
                </SectionCard>

                <SectionCard
                    title="Keamanan operasional"
                    description="Status konfigurasi perlindungan data dan jejak audit."
                    icon={LockIcon}
                >
                    <dl className="space-y-2.5">
                        {Object.entries(security ?? {}).map(([key, value]) => (
                            <div key={key} className="rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                                <dt className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">
                                    {securityLabels[key] ?? key}
                                </dt>
                                <dd className="mt-1 text-sm font-semibold leading-relaxed text-slate-700">{value}</dd>
                            </div>
                        ))}
                    </dl>

                    <div className="mt-4 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs leading-relaxed text-emerald-950">
                        <ClockIcon size={17} className="mt-0.5 shrink-0 text-success" />
                        Setiap perubahan profil, kata sandi, dan pengaturan akan tercatat dengan waktu serta alamat IP petugas.
                    </div>
                </SectionCard>
            </div>
        </AdminLayout>
    );
}
