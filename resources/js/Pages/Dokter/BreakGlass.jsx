import { useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import DoctorLayout from '../../Components/DoctorLayout';
import DrawOutlineButton from '../../Components/DrawOutlineButton';
import Field from '../../Components/Field';
import {
    AlertTriangleIcon,
    CheckCircleIcon,
    LockIcon,
    SearchIcon,
    ShieldCheckIcon,
    UserIcon,
} from '../../Components/Icons';
import PageHeader from '../../Components/PageHeader';
import SectionCard from '../../Components/SectionCard';
import { formatDate } from '../../lib/format';

/** Ubah ke false untuk mengaktifkan kembali formulir akses darurat. */
const isUnderMaintenance = true;

export default function DokterBreakGlass() {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState([]);
    const [searching, setSearching] = useState(false);
    const [searched, setSearched] = useState(false);
    const [selected, setSelected] = useState(null);

    const form = useForm({
        patient_id: '',
        reason: '',
    });

    useEffect(() => {
        const term = query.trim();

        if (term.length < 2) {
            setResults([]);
            setSearched(false);
            setSearching(false);
            return undefined;
        }

        const controller = new AbortController();
        setSearching(true);
        const timer = window.setTimeout(async () => {
            try {
                const response = await fetch(`/dokter/akses-darurat/cari?q=${encodeURIComponent(term)}`, {
                    signal: controller.signal,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error('Pencarian gagal');
                }

                const payload = await response.json();
                setResults(Array.isArray(payload.patients) ? payload.patients : []);
                setSearched(true);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    setResults([]);
                    setSearched(true);
                }
            } finally {
                if (!controller.signal.aborted) {
                    setSearching(false);
                }
            }
        }, 350);

        return () => {
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [query]);

    const choosePatient = (patient) => {
        setSelected(patient);
        form.setData('patient_id', patient.patient_id);
        form.clearErrors('patient_id');
    };

    const submit = (event) => {
        event.preventDefault();
        form.post('/dokter/akses-darurat', {
            preserveScroll: true,
        });
    };

    if (isUnderMaintenance) {
        return (
            <DoctorLayout title="Akses Darurat" active="break-glass">
                <PageHeader eyebrow="Protokol Break-Glass" title="Akses darurat pasien" />

                <section className="app-card mt-6 flex flex-col items-center px-6 py-14 text-center sm:py-20">
                    <span className="grid h-16 w-16 place-items-center rounded-3xl bg-amber-100 text-amber-700">
                        <AlertTriangleIcon size={30} />
                    </span>
                    <h2 className="mt-5 text-2xl font-extrabold text-ink">Maintenance System</h2>
                    <p className="mt-2 max-w-md text-sm leading-relaxed text-slate-600">
                        Fitur akses darurat sedang dalam pemeliharaan sistem dan untuk sementara tidak dapat digunakan.
                        Silakan coba kembali nanti.
                    </p>
                </section>
            </DoctorLayout>
        );
    }

    return (
        <DoctorLayout title="Akses Darurat" active="break-glass">
            <PageHeader
                eyebrow="Protokol Break-Glass"
                title="Akses darurat pasien"
                description="Buka kunjungan darurat untuk pasien terdaftar ketika kondisi mengancam nyawa dan data rekam medis tidak dapat diverifikasi melalui alur normal."
            />

            <div className="mt-6 rounded-3xl border border-red-200 bg-red-50/70 p-4 sm:p-5">
                <div className="flex items-start gap-3">
                    <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-red-100 text-red-700">
                        <AlertTriangleIcon size={22} />
                    </span>
                    <div className="text-sm leading-relaxed text-red-950">
                        <p className="font-extrabold">Gunakan hanya untuk kegawatdaruratan klinis.</p>
                        <p className="mt-1 text-xs sm:text-sm">
                            Tindakan ini membuat kunjungan IGD atas nama Anda, membuka rekam medis, dan mencatat alasan
                            akses secara permanen pada audit trail (INSERT-only). Penyalahgunaan dapat ditelusuri.
                        </p>
                    </div>
                </div>
            </div>

            <form onSubmit={submit} className="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]" noValidate>
                <div className="min-w-0 space-y-5">
                    <SectionCard
                        title="1 · Cari pasien terdaftar"
                        description="Cari berdasarkan NIK, nomor rekam medis, atau nama pasien."
                        icon={SearchIcon}
                    >
                        <div className="relative">
                            <SearchIcon size={19} className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input
                                id="patient-search"
                                type="search"
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                placeholder="Contoh: 317101 atau Siti"
                                className="field-input pl-11"
                                autoComplete="off"
                                aria-label="Cari pasien darurat"
                            />
                            {searching ? (
                                <span
                                    className="absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin rounded-full border-2 border-clinical border-r-transparent"
                                    aria-label="Mencari pasien"
                                />
                            ) : null}
                        </div>

                        {form.errors.patient_id ? (
                            <p className="field-error mt-2" role="alert">
                                <AlertTriangleIcon size={16} className="shrink-0" />
                                {form.errors.patient_id}
                            </p>
                        ) : null}

                        {searched && query.trim().length >= 2 ? (
                            results.length === 0 ? (
                                <p className="mt-4 rounded-2xl bg-slate-50 px-4 py-4 text-sm text-slate-600">
                                    Pasien tidak ditemukan. Pastikan ejaan nama, NIK, atau nomor RM benar.
                                </p>
                            ) : (
                                <ul className="mt-4 space-y-2">
                                    {results.map((patient) => {
                                        const isSelected = selected?.patient_id === patient.patient_id;

                                        return (
                                            <li key={patient.patient_id}>
                                                <button
                                                    type="button"
                                                    onClick={() => choosePatient(patient)}
                                                    className={`flex w-full items-start justify-between gap-3 rounded-2xl border p-3.5 text-left transition ${
                                                        isSelected
                                                            ? 'border-clinical bg-clinical-soft/60'
                                                            : 'border-slate-200 bg-white hover:border-clinical/30 hover:bg-clinical-soft/30'
                                                    }`}
                                                >
                                                    <span className="flex min-w-0 items-start gap-3">
                                                        <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-hygiene-soft text-hygiene-dark">
                                                            <UserIcon size={18} />
                                                        </span>
                                                        <span className="min-w-0">
                                                            <span className="block text-sm font-extrabold text-ink">
                                                                {patient.full_name}
                                                            </span>
                                                            <span className="mt-0.5 block font-mono text-xs text-slate-500">
                                                                {patient.no_rm ?? 'RM -'} · NIK {patient.nik}
                                                            </span>
                                                            <span className="mt-0.5 block text-xs text-slate-500">
                                                                {patient.birth_date
                                                                    ? `${formatDate(patient.birth_date, 'short')}${patient.age !== null ? ` · ${patient.age} tahun` : ''}`
                                                                    : 'Tanggal lahir belum tersedia'}
                                                            </span>
                                                            {patient.allergy_notes ? (
                                                                <span className="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-amber-700">
                                                                    <AlertTriangleIcon size={12} /> Alergi: {patient.allergy_notes}
                                                                </span>
                                                            ) : null}
                                                        </span>
                                                    </span>
                                                    <span className="shrink-0 text-xs font-bold text-clinical">
                                                        {isSelected ? 'Terpilih' : 'Pilih'}
                                                    </span>
                                                </button>
                                            </li>
                                        );
                                    })}
                                </ul>
                            )
                        ) : null}
                    </SectionCard>

                    <SectionCard
                        title="2 · Alasan akses darurat"
                        description="Jelaskan kondisi klinis yang mengharuskan akses segera. Alasan wajib minimal 10 karakter."
                        icon={LockIcon}
                    >
                        {selected ? (
                            <div className="mb-4 flex items-start gap-3 rounded-2xl border border-clinical/20 bg-clinical-soft/60 p-4">
                                <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-clinical text-white">
                                    <CheckCircleIcon size={20} />
                                </span>
                                <div className="min-w-0">
                                    <p className="text-xs font-extrabold uppercase tracking-[0.12em] text-clinical">
                                        Pasien terpilih
                                    </p>
                                    <p className="mt-1 text-base font-extrabold text-ink">{selected.full_name}</p>
                                    <p className="mt-0.5 font-mono text-xs text-slate-600">
                                        {selected.no_rm ?? 'RM -'} · NIK {selected.nik}
                                    </p>
                                </div>
                            </div>
                        ) : (
                            <p className="mb-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 px-4 py-3 text-sm text-slate-600">
                                Pilih pasien dari hasil pencarian terlebih dahulu.
                            </p>
                        )}

                        <Field
                            label="Alasan akses darurat"
                            htmlFor="reason"
                            required
                            error={form.errors.reason}
                            hint={`${form.data.reason.length}/500 karakter · minimal 10 karakter`}
                        >
                            <textarea
                                id="reason"
                                rows={5}
                                value={form.data.reason}
                                onChange={(event) => form.setData('reason', event.target.value)}
                                maxLength={500}
                                placeholder="Contoh: Pasien tidak sadar di triase IGD, keluarga tidak membawa dokumen identitas dan rekam medis tidak dapat diverifikasi."
                                aria-invalid={form.errors.reason ? true : undefined}
                                className={`field-textarea ${
                                    form.errors.reason ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : ''
                                }`}
                            />
                        </Field>

                        <div className="mt-5 flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:justify-end">
                            <DrawOutlineButton
                                type="submit"
                                loading={form.processing}
                                disabled={form.processing || !selected || form.data.reason.trim().length < 10}
                                className="min-h-[48px] px-5 text-sm"
                            >
                                <ShieldCheckIcon size={18} />
                                Buka kunjungan darurat
                            </DrawOutlineButton>
                        </div>
                    </SectionCard>
                </div>

                <aside className="space-y-5">
                    <section className="app-card p-5">
                        <div className="flex items-center gap-3">
                            <span className="grid h-11 w-11 place-items-center rounded-2xl bg-red-50 text-red-700">
                                <ShieldCheckIcon size={21} />
                            </span>
                            <div>
                                <h2 className="text-base font-extrabold text-ink">Yang terjadi setelah konfirmasi</h2>
                                <p className="text-xs text-slate-500">Protokol break-glass</p>
                            </div>
                        </div>
                        <ol className="mt-4 list-decimal space-y-2.5 pl-4 text-xs leading-relaxed text-slate-600">
                            <li>Kunjungan darurat IGD dibuat atas nama dokter yang bertugas.</li>
                            <li>Nomor antrean darurat diterbitkan dan rekam medis dapat segera diisi.</li>
                            <li>Alasan akses, identitas pasien, dan waktu tercatat permanen pada audit trail.</li>
                            <li>Admin fasilitas dapat meninjau seluruh akses darurat melalui audit trail.</li>
                        </ol>
                    </section>

                    <div className="rounded-3xl border border-amber-200 bg-amber-50/70 p-4">
                        <div className="flex items-start gap-2.5">
                            <AlertTriangleIcon size={19} className="mt-0.5 shrink-0 text-amber-700" />
                            <p className="text-xs leading-relaxed text-amber-950">
                                Jangan gunakan akses darurat untuk pasien yang dapat dilayani melalui pendaftaran biasa
                                atau bila rekam medis masih dapat diverifikasi.
                            </p>
                        </div>
                    </div>
                </aside>
            </form>
        </DoctorLayout>
    );
}
