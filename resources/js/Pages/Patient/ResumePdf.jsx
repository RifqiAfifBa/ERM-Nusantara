import { Link } from '@inertiajs/react';
import EmptyState from '../../Components/EmptyState';
import {
    CalendarIcon,
    DownloadIcon,
    ExternalLinkIcon,
    FileTextIcon,
    HistoryIcon,
    QrCodeIcon,
    ShieldCheckIcon,
    StethoscopeIcon,
} from '../../Components/Icons';
import PageHeader from '../../Components/PageHeader';
import PatientLayout from '../../Components/PatientLayout';
import { formatDate } from '../../lib/format';

export default function ResumePdf({ patient, record, streamUrl, downloadUrl }) {
    const qrUrl = record ? `/pasien/paspor-qr?record=${record.record_id}` : '/pasien/paspor-qr';

    return (
        <PatientLayout title="Resume Medis" active="resume" wide>
            <PageHeader
                eyebrow="Dokumen kesehatan resmi"
                title="Resume medis"
                description="Ringkasan satu halaman berisi identitas kunjungan, tanda vital, diagnosis, tindakan, resep, dan kode verifikasi."
                actions={
                    record ? (
                        <>
                            <a
                                href={streamUrl}
                                target="_blank"
                                rel="noreferrer"
                                className="btn-secondary min-h-[48px] text-sm"
                            >
                                <ExternalLinkIcon size={17} /> Buka tab baru
                            </a>
                            <a href={downloadUrl} className="btn-primary min-h-[48px] text-sm">
                                <DownloadIcon size={18} /> Cetak / unduh PDF
                            </a>
                        </>
                    ) : null
                }
            />

            {!record ? (
                <div className="app-card mt-6 p-5">
                    <EmptyState
                        icon={FileTextIcon}
                        title="Resume medis belum tersedia"
                        description="Resume dibuat otomatis setelah dokter menyelesaikan dan menyimpan rekam medis kunjungan Anda."
                        action={
                            <Link href="/pasien/riwayat" className="btn-secondary">
                                <HistoryIcon size={17} /> Lihat riwayat
                            </Link>
                        }
                    />
                </div>
            ) : (
                <>
                    <section className="mt-6 overflow-hidden rounded-3xl border border-white/80 bg-white shadow-card">
                        <div className="flex flex-col gap-4 border-b border-line bg-gradient-to-r from-clinical-soft/80 via-white to-hygiene-soft/60 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between">
                            <div className="flex items-start gap-3.5">
                                <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-clinical text-white shadow-lg shadow-clinical/20">
                                    <FileTextIcon size={22} />
                                </span>
                                <div>
                                    <p className="text-xs font-extrabold uppercase tracking-[0.14em] text-clinical">
                                        Resume Medis · RM {String(record.record_id).padStart(6, '0')}
                                    </p>
                                    <h2 className="mt-1 text-xl font-extrabold tracking-tight text-ink">
                                        {patient?.full_name}
                                    </h2>
                                    <p className="mt-0.5 font-mono text-xs text-slate-500">NIK {patient?.masked_nik}</p>
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:min-w-[34rem]">
                                <div className="rounded-2xl border border-slate-200 bg-white px-3 py-2.5">
                                    <p className="flex items-center gap-1 text-[0.65rem] font-extrabold uppercase tracking-[0.1em] text-slate-400">
                                        <CalendarIcon size={12} /> Kunjungan
                                    </p>
                                    <p className="mt-1 text-sm font-bold text-ink">{formatDate(record.visit_date, 'short')}</p>
                                </div>
                                <div className="rounded-2xl border border-slate-200 bg-white px-3 py-2.5">
                                    <p className="flex items-center gap-1 text-[0.65rem] font-extrabold uppercase tracking-[0.1em] text-slate-400">
                                        <StethoscopeIcon size={12} /> Poliklinik
                                    </p>
                                    <p className="mt-1 truncate text-sm font-bold text-ink">{record.polyclinic_name}</p>
                                </div>
                                <div className="col-span-2 rounded-2xl border border-slate-200 bg-white px-3 py-2.5">
                                    <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.1em] text-slate-400">
                                        Diagnosis utama
                                    </p>
                                    <p className="mt-1 truncate text-sm font-bold text-ink">
                                        {record.icd10_code} · {record.icd10_description}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-2 px-4 py-3 sm:px-5">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800 ring-1 ring-inset ring-emerald-200">
                                <ShieldCheckIcon size={14} /> Resume satu halaman
                            </span>
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-clinical-soft px-3 py-1.5 text-xs font-bold text-clinical">
                                <StethoscopeIcon size={14} /> {record.doctor_name}
                            </span>
                            <Link
                                href={qrUrl}
                                className="ml-auto inline-flex items-center gap-1.5 rounded-full bg-hygiene-soft px-3 py-1.5 text-xs font-bold text-hygiene-dark transition hover:bg-hygiene/15"
                            >
                                <QrCodeIcon size={14} /> Paspor QR
                            </Link>
                        </div>
                    </section>

                    <section className="mt-5 overflow-hidden rounded-3xl border border-slate-200 bg-slate-100 shadow-card">
                        <div className="flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
                            <div className="flex items-center gap-2">
                                <span className="grid h-8 w-8 place-items-center rounded-lg bg-clinical-soft text-clinical">
                                    <FileTextIcon size={16} />
                                </span>
                                <p className="text-sm font-extrabold text-ink">Pratinjau dokumen</p>
                            </div>
                            <p className="hidden text-xs text-slate-500 sm:block">
                                Gunakan pembesaran peramban untuk membaca detail.
                            </p>
                        </div>
                        <div className="p-2 sm:p-4">
                            <iframe
                                src={streamUrl}
                                title={`Resume medis ${patient?.full_name ?? ''}`}
                                className="h-[62vh] min-h-[28rem] w-full rounded-2xl border border-slate-200 bg-white sm:h-[72vh]"
                            >
                                <p className="p-5 text-sm text-slate-600">
                                    Peramban tidak dapat menampilkan PDF di dalam halaman.{' '}
                                    <a href={streamUrl} className="font-bold text-clinical" target="_blank" rel="noreferrer">
                                        Buka resume di tab baru
                                    </a>
                                    .
                                </p>
                            </iframe>
                        </div>
                    </section>

                    <div className="mt-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-2.5 text-xs leading-relaxed text-slate-500">
                            <ShieldCheckIcon size={17} className="mt-0.5 shrink-0 text-success" />
                            Dokumen memuat kode verifikasi dan QR bertanda tangan yang berlaku 90 hari sejak dibuat.
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Link href="/pasien/riwayat" className="btn-ghost min-h-[44px] text-sm">
                                Riwayat lain
                            </Link>
                            <a href={downloadUrl} className="btn-secondary min-h-[44px] px-4 text-sm">
                                <DownloadIcon size={16} /> Unduh PDF
                            </a>
                        </div>
                    </div>
                </>
            )}
        </PatientLayout>
    );
}
