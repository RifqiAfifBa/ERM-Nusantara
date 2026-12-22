import { Link, router } from '@inertiajs/react';
import { useEffect } from 'react';
import {
    ActivityIcon,
    AlertTriangleIcon,
    ArrowRightIcon,
    CalendarIcon,
    CheckCircleIcon,
    ClockIcon,
    FileTextIcon,
    HistoryIcon,
    PillIcon,
    QrCodeIcon,
    ShieldCheckIcon,
    StethoscopeIcon,
    UserIcon,
} from '../../Components/Icons';
import PatientLayout from '../../Components/PatientLayout';
import PageHeader from '../../Components/PageHeader';
import StatCard from '../../Components/StatCard';
import StatusBadge from '../../Components/StatusBadge';
import TextScaleControl from '../../Components/TextScaleControl';
import { formatDate, formatNumber, greeting, statusLabel } from '../../lib/format';

const queueMessages = {
    WAITING: {
        title: 'Silakan menunggu panggilan',
        copy: 'Nomor Anda akan dipanggil petugas ke poliklinik tujuan. Tetap berada di area tunggu.',
        icon: ClockIcon,
    },
    IN_PROGRESS: {
        title: 'Anda sedang dipanggil',
        copy: 'Silakan menuju ruang periksa poliklinik tujuan. Tunjukkan tiket antrean ini kepada petugas.',
        icon: StethoscopeIcon,
    },
    COMPLETED: {
        title: 'Kunjungan hari ini selesai',
        copy: 'Resume medis kunjungan ini sudah tersedia untuk dipratinjau atau diunduh.',
        icon: CheckCircleIcon,
    },
    SKIPPED: {
        title: 'Antrean terlewat',
        copy: 'Nomor Anda terlewat dari panggilan. Segera hubungi petugas ruang periksa untuk arahan lanjutan.',
        icon: AlertTriangleIcon,
    },
    CANCELLED: {
        title: 'Antrean dibatalkan',
        copy: 'Jika membutuhkan layanan, silakan hubungi petugas pendaftaran rumah sakit.',
        icon: AlertTriangleIcon,
    },
};

function QueueTicket({ queue }) {
    if (!queue) {
        return (
            <section className="relative overflow-hidden rounded-[2rem] border border-slate-200 bg-white p-6 shadow-card">
                <div className="medical-grid pointer-events-none absolute inset-0 opacity-30" aria-hidden="true" />
                <div className="relative flex min-h-[18rem] flex-col justify-between">
                    <div>
                        <span className="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3.5 py-2 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                            <CalendarIcon size={15} />
                            Tiket antrean
                        </span>
                        <h2 className="mt-5 text-2xl font-extrabold leading-snug tracking-tight text-ink">
                            Belum ada antrean hari ini.
                        </h2>
                        <p className="mt-2 max-w-sm text-sm leading-relaxed text-slate-600">
                            Antrean aktif akan tampil di sini setelah petugas mendaftarkan kunjungan Anda. Riwayat
                            kesehatan tetap dapat dibuka kapan saja.
                        </p>
                    </div>
                    <Link href="/pasien/riwayat" className="btn-secondary mt-6 w-fit">
                        <HistoryIcon size={18} /> Buka riwayat kesehatan
                    </Link>
                </div>
            </section>
        );
    }

    const meta = queueMessages[queue.status] ?? queueMessages.WAITING;
    const MetaIcon = meta.icon;
    const queueRecordQuery = queue.record_id ? `?record=${queue.record_id}` : '';

    return (
        <section className="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-clinical-dark via-clinical to-hygiene-dark p-5 text-white shadow-dock sm:p-6">
            <div className="medical-grid pointer-events-none absolute inset-0 opacity-20" aria-hidden="true" />
            <div className="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-hygiene/30 blur-3xl" aria-hidden="true" />
            <div className="relative flex min-h-[20rem] flex-col">
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <p className="text-xs font-extrabold uppercase tracking-[0.16em] text-white/60">Tiket antrean hari ini</p>
                        <p className="mt-1 text-sm text-white/70">{formatDate(queue.visit_date, 'full')}</p>
                    </div>
                    <span className="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-bold text-white/85">
                        <span className={`h-1.5 w-1.5 rounded-full ${queue.status === 'IN_PROGRESS' ? 'animate-pulse bg-amber-300' : 'bg-white/60'}`} />
                        {statusLabel(queue.status)}
                    </span>
                </div>

                <div className="mt-4 text-center">
                    <p className="text-xs font-bold uppercase tracking-[0.2em] text-white/50">Nomor antrean</p>
                    <p className="mt-1 text-[5.5rem] font-extrabold leading-none tracking-tighter sm:text-[7rem]">
                        {queue.queue_number}
                    </p>
                </div>

                <div className="mt-auto rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm">
                    <div className="flex items-start gap-3">
                        <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/15">
                            <MetaIcon size={20} />
                        </span>
                        <div className="min-w-0">
                            <p className="text-sm font-extrabold">{meta.title}</p>
                            <p className="mt-0.5 text-xs leading-relaxed text-white/65">{meta.copy}</p>
                        </div>
                    </div>
                    <div className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-white/10 pt-3 text-xs text-white/70">
                        <span className="inline-flex items-center gap-1.5">
                            <StethoscopeIcon size={14} /> {queue.polyclinic_name}
                        </span>
                        <span className="inline-flex items-center gap-1.5">
                            <UserIcon size={14} /> {queue.doctor_name}
                        </span>
                        {queue.is_emergency ? (
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-red-400/20 px-2 py-0.5 font-bold text-red-100">
                                <AlertTriangleIcon size={12} /> Darurat
                            </span>
                        ) : null}
                        {queue.call_count > 0 ? (
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2 py-0.5 font-bold">
                                Panggilan {queue.call_count}/3
                            </span>
                        ) : null}
                    </div>
                    {queue.status === 'SKIPPED' ? (
                        <p className="mt-3 rounded-xl bg-amber-300/20 px-3 py-2 text-xs font-semibold leading-relaxed text-amber-50">
                            Dokter telah memanggil hingga tiga kali. Hubungi petugas ruang periksa agar dapat diarahkan
                            kembali sesuai kebijakan fasilitas.
                        </p>
                    ) : null}
                </div>

                {queue.record_id ? (
                    <div className="mt-3 grid grid-cols-2 gap-2">
                        <Link
                            href={`/pasien/pdf-preview${queueRecordQuery}`}
                            className="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-2xl bg-white px-3 text-sm font-bold text-clinical transition hover:bg-hygiene-soft"
                        >
                            <FileTextIcon size={17} /> Resume PDF
                        </Link>
                        <Link
                            href={`/pasien/paspor-qr${queueRecordQuery}`}
                            className="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-2xl border border-white/25 bg-white/10 px-3 text-sm font-bold text-white transition hover:bg-white/20"
                        >
                            <QrCodeIcon size={17} /> Paspor QR
                        </Link>
                    </div>
                ) : null}
            </div>
        </section>
    );
}

function MedicationChip({ medication }) {
    return (
        <span className="inline-flex max-w-full items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-[0.7rem] font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">
            <PillIcon size={12} className="shrink-0 text-hygiene-dark" />
            <span className="truncate">
                {medication.name} · {medication.dosage}
            </span>
        </span>
    );
}

export default function PatientDashboard({ patient, todayQueue, history = [], latestRecord, stats }) {
    const firstName = patient?.full_name?.split(' ')[0] ?? 'Pasien';
    const hasRecord = Boolean(latestRecord);
    const recordQuery = hasRecord ? `?record=${latestRecord.record_id}` : '';

    useEffect(() => {
        const refresh = () => {
            router.reload({
                only: ['todayQueue', 'latestRecord', 'history', 'stats'],
                preserveScroll: true,
                preserveState: true,
            });
        };

        if (patient?.nik && window.Echo) {
            const channelName = `patient-queue.${patient.nik}`;
            const channel = window.Echo.private(channelName);

            channel.listen('.queue.updated', refresh);

            return () => {
                channel.stopListening('.queue.updated', refresh);
                window.Echo.leave(channelName);
            };
        }

        const timer = window.setInterval(refresh, 15000);

        return () => window.clearInterval(timer);
    }, [patient?.nik]);

    return (
        <PatientLayout title="Beranda" active="dashboard" wide>
            <PageHeader
                eyebrow={`${greeting()} · ${formatDate(new Date(), 'full')}`}
                title={`${greeting()}, ${firstName}`}
                description="Tiket antrean, ringkasan kesehatan, serta akses resume medis Anda ada di satu tempat."
                actions={
                    <TextScaleControl className="sm:hidden" />
                }
            />

            <div className="mt-6 grid gap-5 lg:grid-cols-[1.02fr_0.98fr]">
                <div className="order-2 space-y-5 lg:order-1">
                    <section className="app-card overflow-hidden">
                        <div className="flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between">
                            <div className="flex min-w-0 items-start gap-4">
                                <span className="grid h-16 w-16 shrink-0 place-items-center rounded-3xl bg-clinical text-lg font-extrabold text-white shadow-lg shadow-clinical/20">
                                    {patient?.initials}
                                </span>
                                <div className="min-w-0">
                                    <p className="eyebrow">Kartu identitas pasien</p>
                                    <h2 className="mt-1 truncate text-xl font-extrabold tracking-tight text-ink">
                                        {patient?.full_name}
                                    </h2>
                                    <p className="mt-1 font-mono text-xs font-semibold text-slate-500">
                                        NIK {patient?.masked_nik}
                                    </p>
                                    <p className="mt-1 text-xs text-slate-500">
                                        {patient?.age !== null ? `${patient.age} tahun` : ''}
                                        {patient?.birth_date ? ` · lahir ${formatDate(patient.birth_date, 'short')}` : ''}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-2 border-t border-line bg-slate-50/70 p-4">
                            <div className="rounded-xl bg-white px-3 py-2.5">
                                <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">Kontak</p>
                                <p className="mt-0.5 text-sm font-bold text-ink">{patient?.phone_number ?? '-'}</p>
                            </div>
                            <div className="rounded-xl bg-white px-3 py-2.5">
                                <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">Bergabung</p>
                                <p className="mt-0.5 text-sm font-bold text-ink">{formatDate(patient?.member_since, 'month')}</p>
                            </div>
                        </div>

                        {patient?.allergy_notes ? (
                            <div className="flex items-start gap-2.5 border-t border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                                <AlertTriangleIcon size={18} className="mt-0.5 shrink-0 text-warning" />
                                <div>
                                    <p className="font-extrabold">Catatan alergi</p>
                                    <p className="mt-0.5 text-xs leading-relaxed">{patient.allergy_notes}</p>
                                </div>
                            </div>
                        ) : null}
                    </section>

                    <section className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <StatCard
                            icon={HistoryIcon}
                            label="Total kunjungan"
                            value={formatNumber(stats?.totalVisits)}
                            hint="Rekam medis tersimpan"
                            tone="clinical"
                        />
                        <StatCard
                            icon={PillIcon}
                            label="Total resep"
                            value={formatNumber(stats?.totalPrescriptions)}
                            hint="Obat tercatat"
                            tone="teal"
                        />
                        <div className="col-span-2 sm:col-span-1">
                            <StatCard
                                icon={CalendarIcon}
                                label="Kunjungan terakhir"
                                value={stats?.lastVisitDate ? formatDate(stats.lastVisitDate, 'short') : '-'}
                                hint="Tanggal pemeriksaan"
                                tone="amber"
                            />
                        </div>
                    </section>

                    <div className="grid gap-3 sm:grid-cols-3">
                        {hasRecord ? (
                            <Link
                                href={`/pasien/pdf-preview${recordQuery}`}
                                className="group flex min-h-[4.5rem] items-center gap-3 rounded-3xl bg-clinical p-4 text-white shadow-lg shadow-clinical/20 transition hover:bg-clinical-dark"
                            >
                                <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15">
                                    <FileTextIcon size={22} />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block text-base font-extrabold">Lihat resume medis</span>
                                    <span className="mt-0.5 block text-xs text-white/65">Pratinjau dan unduh PDF</span>
                                </span>
                                <ArrowRightIcon size={18} className="shrink-0 text-white/60 transition group-hover:translate-x-0.5" />
                            </Link>
                        ) : (
                            <div className="flex min-h-[4.5rem] items-center gap-3 rounded-3xl bg-slate-200 p-4 text-slate-500" aria-disabled="true">
                                <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/60">
                                    <FileTextIcon size={22} />
                                </span>
                                <span className="text-sm font-bold">Resume tersedia setelah kunjungan pertama.</span>
                            </div>
                        )}

                        <Link
                            href="/pasien/surat-sakit"
                            className="group flex min-h-[4.5rem] items-center gap-3 rounded-3xl border border-amber-200 bg-amber-50 p-4 text-amber-950 shadow-sm transition hover:border-amber-300 hover:bg-amber-100/80"
                        >
                            <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white text-warning ring-1 ring-inset ring-amber-200">
                                <CalendarIcon size={22} />
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="block text-base font-extrabold">Surat sakit &amp; medis</span>
                                <span className="mt-0.5 block text-xs text-amber-800">Unduh PDF resmi dokter</span>
                            </span>
                            <ArrowRightIcon size={18} className="shrink-0 text-amber-700/70 transition group-hover:translate-x-0.5" />
                        </Link>

                        {hasRecord ? (
                            <Link
                                href={`/pasien/paspor-qr${recordQuery}`}
                                className="group flex min-h-[4.5rem] items-center gap-3 rounded-3xl bg-hygiene p-4 text-white shadow-lg shadow-hygiene/20 transition hover:bg-hygiene-dark"
                            >
                                <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15">
                                    <QrCodeIcon size={22} />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block text-base font-extrabold">Tampilkan paspor QR</span>
                                    <span className="mt-0.5 block text-xs text-white/70">Verifikasi resume secara aman</span>
                                </span>
                                <ArrowRightIcon size={18} className="shrink-0 text-white/60 transition group-hover:translate-x-0.5" />
                            </Link>
                        ) : (
                            <div className="flex min-h-[4.5rem] items-center gap-3 rounded-3xl bg-slate-200 p-4 text-slate-500" aria-disabled="true">
                                <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/60">
                                    <QrCodeIcon size={22} />
                                </span>
                                <span className="text-sm font-bold">Paspor QR terbit bersama resume medis.</span>
                            </div>
                        )}
                    </div>
                </div>

                <div className="order-1 lg:order-2">
                    <QueueTicket queue={todayQueue} />
                </div>
            </div>

            <section className="mt-6">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p className="eyebrow">Jejak kesehatan</p>
                        <h2 className="mt-2 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Riwayat terbaru</h2>
                        <p className="mt-1 text-sm text-slate-600">Lima kunjungan terakhir beserta diagnosis dan resep.</p>
                    </div>
                    <Link href="/pasien/riwayat" className="btn-ghost w-fit text-sm">
                        Lihat semua riwayat <ArrowRightIcon size={16} />
                    </Link>
                </div>

                {history.length === 0 ? (
                    <div className="mt-4 rounded-3xl border border-dashed border-slate-300 bg-white/70 px-6 py-10 text-center">
                        <span className="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-clinical-soft text-clinical">
                            <ActivityIcon size={25} />
                        </span>
                        <h3 className="mt-4 text-lg font-extrabold text-ink">Belum ada riwayat kunjungan</h3>
                        <p className="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">
                            Setelah pemeriksaan pertama selesai, ringkasan diagnosis dan resep akan tampil di sini.
                        </p>
                    </div>
                ) : (
                    <ol className="mt-4 space-y-3">
                        {history.map((record) => (
                            <li key={record.record_id} className="app-card relative overflow-hidden p-4 sm:p-5">
                                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div className="flex min-w-0 items-start gap-3.5">
                                        <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-clinical-soft text-clinical">
                                            <StethoscopeIcon size={21} />
                                        </span>
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="text-xs font-extrabold uppercase tracking-[0.12em] text-hygiene-dark">
                                                    {formatDate(record.visit_date, 'short')}
                                                </p>
                                                <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[0.65rem] font-bold text-slate-500">
                                                    RM {String(record.record_id).padStart(6, '0')}
                                                </span>
                                            </div>
                                            <h3 className="mt-1 text-base font-extrabold leading-snug text-ink">
                                                {record.icd10_code} · {record.icd10_description}
                                            </h3>
                                            <p className="mt-0.5 text-xs text-slate-500">
                                                {record.polyclinic_name} · {record.doctor_name}
                                            </p>
                                            {record.medications?.length > 0 ? (
                                                <div className="mt-2.5 flex flex-wrap gap-1.5">
                                                    {record.medications.slice(0, 3).map((medication) => (
                                                        <MedicationChip key={medication.prescription_id} medication={medication} />
                                                    ))}
                                                    {record.medications.length > 3 ? (
                                                        <span className="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[0.7rem] font-bold text-slate-500">
                                                            +{record.medications.length - 3} obat
                                                        </span>
                                                    ) : null}
                                                </div>
                                            ) : (
                                                <p className="mt-2 text-xs text-slate-400">Tanpa resep obat</p>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex shrink-0 flex-wrap gap-2 sm:flex-col">
                                        <Link
                                            href={`/pasien/pdf-preview?record=${record.record_id}`}
                                            className="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-clinical/20 bg-clinical-soft px-3 text-xs font-bold text-clinical transition hover:border-clinical/40"
                                        >
                                            <FileTextIcon size={15} /> Resume
                                        </Link>
                                        <Link
                                            href={`/pasien/paspor-qr?record=${record.record_id}`}
                                            className="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-600 transition hover:border-hygiene/30 hover:text-hygiene-dark"
                                        >
                                            <QrCodeIcon size={15} /> QR
                                        </Link>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ol>
                )}
            </section>

            <div className="mt-6 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 text-xs leading-relaxed text-emerald-950">
                <ShieldCheckIcon size={18} className="mt-0.5 shrink-0 text-success" />
                Resume hanya dapat diakses melalui sesi akun Anda atau tautan QR bertanda tangan yang berlaku 90 hari.
            </div>
        </PatientLayout>
    );
}
