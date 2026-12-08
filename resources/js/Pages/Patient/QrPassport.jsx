import { Link } from '@inertiajs/react';
import { useState } from 'react';
import EmptyState from '../../Components/EmptyState';
import {
    CheckCircleIcon,
    DownloadIcon,
    ExternalLinkIcon,
    FileTextIcon,
    HistoryIcon,
    QrCodeIcon,
    ShieldCheckIcon,
} from '../../Components/Icons';
import PageHeader from '../../Components/PageHeader';
import PatientLayout from '../../Components/PatientLayout';
import StatusBadge from '../../Components/StatusBadge';
import { formatDate, formatDateTime } from '../../lib/format';

export default function QrPassport({
    patient,
    record,
    qrDataUri,
    verificationUrl,
    verificationCode,
    validUntil,
}) {
    const [copied, setCopied] = useState(false);

    const copyVerificationUrl = async () => {
        if (!verificationUrl || !navigator.clipboard) {
            return;
        }

        try {
            await navigator.clipboard.writeText(verificationUrl);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2500);
        } catch {
            setCopied(false);
        }
    };

    return (
        <PatientLayout title="Paspor QR" active="qr" wide>
            <PageHeader
                eyebrow="Verifikasi aman"
                title="Paspor QR medis"
                description="Tunjukkan QR ini kepada tenaga kesehatan untuk memverifikasi resume medis tanpa membuka seluruh isi rekam medis."
                actions={
                    record && qrDataUri ? (
                        <a
                            href={qrDataUri}
                            download={`paspor-qr-${record.record_id}.svg`}
                            className="btn-primary min-h-[48px] text-sm"
                        >
                            <DownloadIcon size={18} /> Unduh QR
                        </a>
                    ) : null
                }
            />

            {!record || !qrDataUri ? (
                <div className="app-card mt-6 p-5">
                    <EmptyState
                        icon={QrCodeIcon}
                        title="Paspor QR belum tersedia"
                        description="QR dibuat otomatis dari resume medis kunjungan yang sudah diselesaikan dokter."
                        action={
                            <Link href="/pasien/riwayat" className="btn-secondary">
                                <HistoryIcon size={17} /> Lihat riwayat
                            </Link>
                        }
                    />
                </div>
            ) : (
                <div className="mt-6 grid gap-5 lg:grid-cols-[0.9fr_1.1fr]">
                    <section className="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-ink via-clinical-dark to-clinical p-5 text-white shadow-dock sm:p-6">
                        <div className="medical-grid pointer-events-none absolute inset-0 opacity-20" aria-hidden="true" />
                        <div className="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-hygiene/30 blur-3xl" aria-hidden="true" />
                        <div className="relative">
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.2em] text-white/55">
                                        {patient?.full_name ? 'RS Nusantara Sehat' : 'Paspor QR'}
                                    </p>
                                    <h2 className="mt-1 text-xl font-extrabold tracking-tight">Paspor QR Medis</h2>
                                </div>
                                <StatusBadge status="VALID" />
                            </div>

                            <div className="mx-auto mt-6 w-full max-w-[19rem] rounded-[1.8rem] bg-white p-4 shadow-2xl">
                                <img
                                    src={qrDataUri}
                                    alt={`QR verifikasi resume medis ${patient?.full_name ?? ''}`}
                                    className="mx-auto aspect-square w-full"
                                />
                                <div className="mt-3 border-t border-slate-200 pt-3 text-center">
                                    <p className="text-[0.6rem] font-extrabold uppercase tracking-[0.16em] text-slate-400">
                                        Kode verifikasi
                                    </p>
                                    <p className="mt-1 break-all font-mono text-sm font-extrabold tracking-wider text-ink">
                                        {verificationCode}
                                    </p>
                                </div>
                            </div>

                            <div className="mt-5 rounded-2xl border border-white/15 bg-white/10 p-3.5 backdrop-blur-sm">
                                <p className="text-xs font-bold text-white/85">
                                    {patient?.full_name}
                                </p>
                                <p className="mt-0.5 font-mono text-[0.7rem] text-white/60">NIK {patient?.masked_nik}</p>
                                <p className="mt-1.5 text-[0.7rem] text-white/60">
                                    Berlaku hingga {formatDate(validUntil)}
                                </p>
                            </div>
                        </div>
                    </section>

                    <div className="space-y-4">
                        <section className="app-card overflow-hidden">
                            <div className="border-b border-line px-4 py-3.5 sm:px-5">
                                <div className="flex items-center gap-2.5">
                                    <span className="grid h-10 w-10 place-items-center rounded-xl bg-clinical-soft text-clinical">
                                        <FileTextIcon size={19} />
                                    </span>
                                    <div>
                                        <h2 className="text-base font-extrabold text-ink">Ringkasan tervalidasi</h2>
                                        <p className="text-xs text-slate-500">Data terbatas yang boleh ditampilkan kepada verifikator.</p>
                                    </div>
                                </div>
                            </div>
                            <dl className="divide-y divide-line px-4 sm:px-5">
                                <div className="grid grid-cols-[7.5rem_1fr] gap-3 py-3">
                                    <dt className="text-xs font-bold text-slate-500">Tanggal kunjungan</dt>
                                    <dd className="text-sm font-semibold text-ink">{formatDate(record.visit_date, 'full')}</dd>
                                </div>
                                <div className="grid grid-cols-[7.5rem_1fr] gap-3 py-3">
                                    <dt className="text-xs font-bold text-slate-500">Poliklinik</dt>
                                    <dd className="text-sm font-semibold text-ink">{record.polyclinic_name}</dd>
                                </div>
                                <div className="grid grid-cols-[7.5rem_1fr] gap-3 py-3">
                                    <dt className="text-xs font-bold text-slate-500">Dokter</dt>
                                    <dd className="text-sm font-semibold text-ink">{record.doctor_name}</dd>
                                </div>
                                <div className="grid grid-cols-[7.5rem_1fr] gap-3 py-3">
                                    <dt className="text-xs font-bold text-slate-500">Diagnosis</dt>
                                    <dd className="text-sm font-semibold text-ink">
                                        <span className="font-mono text-clinical">{record.icd10_code}</span> · {record.icd10_description}
                                    </dd>
                                </div>
                                <div className="grid grid-cols-[7.5rem_1fr] gap-3 py-3">
                                    <dt className="text-xs font-bold text-slate-500">Masa berlaku</dt>
                                    <dd className="text-sm font-semibold text-ink">{formatDateTime(validUntil)}</dd>
                                </div>
                            </dl>
                        </section>

                        <section className="app-card p-4 sm:p-5">
                            <h2 className="flex items-center gap-2 text-base font-extrabold text-ink">
                                <ShieldCheckIcon size={19} className="text-success" /> Cara verifikasi
                            </h2>
                            <ol className="mt-3 space-y-3">
                                <li className="flex items-start gap-3">
                                    <span className="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-clinical-soft text-xs font-extrabold text-clinical">1</span>
                                    <p className="text-sm leading-relaxed text-slate-600">Petugas memindai QR menggunakan kamera ponsel.</p>
                                </li>
                                <li className="flex items-start gap-3">
                                    <span className="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-clinical-soft text-xs font-extrabold text-clinical">2</span>
                                    <p className="text-sm leading-relaxed text-slate-600">Tautan bertanda tangan membuka halaman verifikasi resmi rumah sakit.</p>
                                </li>
                                <li className="flex items-start gap-3">
                                    <span className="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-clinical-soft text-xs font-extrabold text-clinical">3</span>
                                    <p className="text-sm leading-relaxed text-slate-600">Petugas mencocokkan kode verifikasi, identitas tersamar, dan diagnosis.</p>
                                </li>
                            </ol>

                            <div className="mt-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-3">
                                <p className="break-all font-mono text-[0.65rem] leading-relaxed text-slate-500">{verificationUrl}</p>
                                <div className="mt-2 flex flex-wrap gap-2">
                                    <button type="button" onClick={copyVerificationUrl} className="btn-ghost min-h-[40px] bg-white px-3 text-xs">
                                        {copied ? (
                                            <>
                                                <CheckCircleIcon size={15} className="text-success" /> Tautan disalin
                                            </>
                                        ) : (
                                            'Salin tautan'
                                        )}
                                    </button>
                                    <a
                                        href={verificationUrl}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="btn-ghost min-h-[40px] bg-white px-3 text-xs"
                                    >
                                        <ExternalLinkIcon size={15} /> Buka verifikasi
                                    </a>
                                </div>
                            </div>
                        </section>

                        <div className="flex flex-col gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div className="flex items-start gap-2.5 text-xs leading-relaxed text-emerald-950">
                                <ShieldCheckIcon size={17} className="mt-0.5 shrink-0 text-success" />
                                QR hanya membuka data identitas tersamar, diagnosis, dokter, dan tanggal kunjungan.
                            </div>
                            <Link href={`/pasien/pdf-preview?record=${record.record_id}`} className="btn-secondary min-h-[44px] shrink-0 px-4 text-sm">
                                <FileTextIcon size={16} /> Resume
                            </Link>
                        </div>
                    </div>
                </div>
            )}
        </PatientLayout>
    );
}
