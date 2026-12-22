import { Link } from '@inertiajs/react';
import EmptyState from '../../Components/EmptyState';
import {
    CalendarIcon,
    ClipboardCheckIcon,
    DownloadIcon,
    FileTextIcon,
    ShieldCheckIcon,
    StethoscopeIcon,
} from '../../Components/Icons';
import PageHeader from '../../Components/PageHeader';
import Pagination from '../../Components/Pagination';
import PatientLayout from '../../Components/PatientLayout';
import StatCard from '../../Components/StatCard';
import { formatDate, formatDateTime, formatNumber } from '../../lib/format';

function typeBadgeClass(type) {
    if (type === 'SICK_LEAVE') {
        return 'bg-amber-50 text-amber-800 ring-amber-200';
    }

    if (type === 'HEALTH') {
        return 'bg-emerald-50 text-emerald-800 ring-emerald-200';
    }

    return 'bg-clinical-soft text-clinical ring-clinical/20';
}

export default function PatientMedicalCertificates({ patient, certificates, stats = {} }) {
    return (
        <PatientLayout title="Surat Sakit & Keterangan Medis" active="certificates" wide>
            <PageHeader
                eyebrow="Dokumen resmi Anda"
                title="Surat sakit & keterangan medis"
                description="Unduh surat sakit, surat sehat, atau surat keterangan medis yang telah ditandatangani elektronik oleh dokter."
                actions={
                    <Link href="/pasien/dashboard" className="btn-ghost min-h-[48px] text-sm">
                        Kembali ke beranda
                    </Link>
                }
            />

            <section className="mt-6 grid grid-cols-3 gap-3" aria-label="Ringkasan surat">
                <StatCard
                    icon={FileTextIcon}
                    label="Total surat"
                    value={formatNumber(stats?.total)}
                    hint="Dokumen tersedia"
                    tone="clinical"
                />
                <StatCard
                    icon={CalendarIcon}
                    label="Surat sakit"
                    value={formatNumber(stats?.sickLeave)}
                    hint="Izin istirahat"
                    tone="amber"
                />
                <StatCard
                    icon={ClipboardCheckIcon}
                    label="Surat lainnya"
                    value={formatNumber(stats?.other)}
                    hint="Sehat & medis"
                    tone="teal"
                />
            </section>

            <section className="mt-6">
                {certificates?.data?.length === 0 ? (
                    <div className="app-card p-6">
                        <EmptyState
                            icon={FileTextIcon}
                            title="Belum ada surat sakit atau surat medis"
                            description="Jika dokter menerbitkan surat keterangan sakit, sehat, atau medis pada kunjungan Anda, dokumennya akan muncul di sini dan siap diunduh."
                            action={
                                <Link href="/pasien/riwayat" className="btn-primary">
                                    Lihat riwayat kunjungan
                                </Link>
                            }
                        />
                    </div>
                ) : (
                    <div className="space-y-4">
                        {certificates.data.map((certificate) => (
                            <article key={certificate.certificate_id} className="app-card overflow-hidden">
                                <div className="flex flex-col gap-3 border-b border-line bg-slate-50/70 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className={`rounded-full px-3 py-1 text-xs font-extrabold ring-1 ring-inset ${typeBadgeClass(certificate.type)}`}>
                                            {certificate.type_label}
                                        </span>
                                        <span className="rounded-full bg-white px-2.5 py-1 font-mono text-[0.7rem] font-bold text-slate-600 ring-1 ring-inset ring-slate-200">
                                            {certificate.certificate_number}
                                        </span>
                                    </div>
                                    <p className="text-xs text-slate-500">
                                        Diterbitkan {formatDateTime(certificate.issued_at)}
                                    </p>
                                </div>

                                <div className="p-4 sm:p-5">
                                    <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                        <div className="flex min-w-0 items-start gap-3.5">
                                            <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-clinical-soft text-clinical">
                                                <StethoscopeIcon size={22} />
                                            </span>
                                            <div className="min-w-0">
                                                <h2 className="text-lg font-extrabold leading-snug text-ink">
                                                    {certificate.type_label}
                                                </h2>
                                                <p className="mt-0.5 text-sm text-slate-600">
                                                    {certificate.polyclinic_name} · {certificate.doctor_name}
                                                </p>

                                                {certificate.type === 'SICK_LEAVE' && certificate.start_date ? (
                                                    <div className="mt-3 inline-flex flex-wrap items-center gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-sm font-bold text-amber-950">
                                                        <CalendarIcon size={16} className="shrink-0 text-warning" />
                                                        <span>
                                                            Istirahat {certificate.rest_days} hari:{' '}
                                                            {formatDate(certificate.start_date, 'long')} s.d.{' '}
                                                            {formatDate(certificate.end_date, 'long')}
                                                        </span>
                                                    </div>
                                                ) : null}

                                                {certificate.purpose ? (
                                                    <p className="mt-2.5 text-sm text-slate-600">
                                                        <span className="font-bold text-ink">Keperluan:</span> {certificate.purpose}
                                                    </p>
                                                ) : null}

                                                {certificate.notes ? (
                                                    <p className="mt-1.5 text-sm leading-relaxed text-slate-600">
                                                        {certificate.notes}
                                                    </p>
                                                ) : null}
                                            </div>
                                        </div>

                                        <div className="flex shrink-0 flex-col gap-2 sm:flex-row lg:flex-col">
                                            <a
                                                href={certificate.download_url}
                                                className="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-2xl bg-clinical px-5 text-sm font-extrabold text-white shadow-lg shadow-clinical/20 transition hover:bg-clinical-dark"
                                            >
                                                <DownloadIcon size={18} /> Unduh PDF
                                            </a>
                                            <a
                                                href={certificate.stream_url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 text-sm font-bold text-slate-700 transition hover:border-clinical/30 hover:text-clinical"
                                            >
                                                <FileTextIcon size={17} /> Pratinjau
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        ))}
                    </div>
                )}

                <div className="mt-5">
                    <Pagination paginator={certificates} />
                </div>
            </section>

            <div className="mt-6 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 text-xs leading-relaxed text-emerald-950">
                <ShieldCheckIcon size={18} className="mt-0.5 shrink-0 text-success" />
                <p>
                    Surat PDF dilengkapi tanda tangan elektronik dokter (SIP/STR) dan kode QR verifikasi resmi yang dapat
                    dipindai oleh instansi atau tempat kerja Anda untuk memastikan keaslian dokumen ({patient?.full_name}).
                </p>
            </div>
        </PatientLayout>
    );
}
