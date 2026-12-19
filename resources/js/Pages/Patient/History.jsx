import { Link } from '@inertiajs/react';
import {
    AlertTriangleIcon,
    CalendarIcon,
    ClipboardCheckIcon,
    FileTextIcon,
    HistoryIcon,
    PillIcon,
    QrCodeIcon,
    StethoscopeIcon,
} from '../../Components/Icons';
import EmptyState from '../../Components/EmptyState';
import PageHeader from '../../Components/PageHeader';
import Pagination from '../../Components/Pagination';
import PatientLayout from '../../Components/PatientLayout';
import StatCard from '../../Components/StatCard';
import { formatDate, formatNumber } from '../../lib/format';

function MedicationItem({ medication }) {
    return (
        <li className="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5">
            <div className="flex items-start gap-2">
                <span className="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-white text-hygiene-dark ring-1 ring-inset ring-slate-200">
                    <PillIcon size={14} />
                </span>
                <div className="min-w-0">
                    <p className="text-xs font-extrabold leading-snug text-ink">{medication.name}</p>
                    <p className="mt-0.5 text-[0.7rem] text-slate-500">
                        {medication.dosage} · {medication.instruction}
                    </p>
                </div>
            </div>
        </li>
    );
}

export default function PatientHistory({ patient, records, stats }) {
    return (
        <PatientLayout title="Riwayat Kesehatan" active="history" wide>
            <PageHeader
                eyebrow="Jejak kesehatan Anda"
                title="Riwayat kunjungan"
                description="Telusuri diagnosis, dokter, tindakan, dan resep dari setiap kunjungan yang tersimpan."
                actions={
                    <Link href="/pasien/dashboard" className="btn-ghost min-h-[48px] text-sm">
                        <HistoryIcon size={17} /> Kembali ke beranda
                    </Link>
                }
            />

            <section className="mt-6 grid grid-cols-3 gap-3" aria-label="Ringkasan riwayat">
                <StatCard
                    icon={CalendarIcon}
                    label="Total kunjungan"
                    value={formatNumber(stats?.totalVisits)}
                    hint="Rekam medis"
                    tone="clinical"
                />
                <StatCard
                    icon={PillIcon}
                    label="Total resep"
                    value={formatNumber(stats?.totalPrescriptions)}
                    hint="Obat tercatat"
                    tone="teal"
                />
                <StatCard
                    icon={ClipboardCheckIcon}
                    label="Kunjungan terakhir"
                    value={stats?.lastVisitDate ? formatDate(stats.lastVisitDate, 'short') : '-'}
                    hint="Tanggal pemeriksaan"
                    tone="amber"
                />
            </section>

            {patient?.allergy_notes ? (
                <div className="mt-5 flex items-start gap-3 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-950">
                    <AlertTriangleIcon size={20} className="mt-0.5 shrink-0 text-warning" />
                    <div>
                        <p className="text-sm font-extrabold">Catatan alergi aktif</p>
                        <p className="mt-0.5 text-sm leading-relaxed">{patient.allergy_notes}</p>
                        <p className="mt-1 text-xs text-amber-800">
                            Sampaikan kembali kepada dokter sebelum menerima resep baru.
                        </p>
                    </div>
                </div>
            ) : null}

            <section className="mt-5">
                <div className="mb-4 flex items-end justify-between gap-3">
                    <div>
                        <p className="eyebrow">Lini masa medis</p>
                        <h2 className="mt-1.5 text-2xl font-extrabold tracking-tight text-ink">
                            {records?.total ?? 0} rekam medis
                        </h2>
                    </div>
                    <p className="hidden text-xs text-slate-500 sm:block">Halaman {records?.current_page ?? 1} dari {records?.last_page ?? 1}</p>
                </div>

                {records?.data?.length === 0 ? (
                    <div className="app-card p-5">
                        <EmptyState
                            icon={HistoryIcon}
                            title="Belum ada riwayat kunjungan"
                            description="Setelah kunjungan pertama selesai, diagnosis dan resep Anda akan muncul di halaman ini."
                            action={
                                <Link href="/pasien/dashboard" className="btn-primary">
                                    Kembali ke beranda
                                </Link>
                            }
                        />
                    </div>
                ) : (
                    <ol className="relative space-y-4 before:absolute before:bottom-8 before:left-[1.15rem] before:top-8 before:w-0.5 before:bg-gradient-to-b before:from-hygiene before:to-hygiene/10 sm:before:left-[1.4rem]">
                        {records.data.map((record) => (
                            <li key={record.record_id} className="relative pl-11 sm:pl-14">
                                <span className="absolute left-0 top-5 grid h-[2.3rem] w-[2.3rem] place-items-center rounded-2xl bg-hygiene text-white shadow-lg shadow-hygiene/20 sm:h-12 sm:w-12">
                                    <StethoscopeIcon size={20} />
                                </span>

                                <article className="app-card overflow-hidden">
                                    <div className="flex flex-col gap-3 border-b border-line bg-slate-50/60 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <p className="text-xs font-extrabold uppercase tracking-[0.12em] text-hygiene-dark">
                                                {formatDate(record.visit_date, 'full')}
                                            </p>
                                            <p className="mt-0.5 text-xs text-slate-500">
                                                {record.polyclinic_name} · {record.doctor_name}
                                            </p>
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="rounded-full bg-white px-2.5 py-1 text-[0.65rem] font-bold text-slate-500 ring-1 ring-inset ring-slate-200">
                                                RM {String(record.record_id).padStart(6, '0')}
                                            </span>
                                            <span className="rounded-full bg-clinical-soft px-2.5 py-1 text-[0.65rem] font-bold text-clinical">
                                                {record.prescription_count} resep
                                            </span>
                                        </div>
                                    </div>

                                    <div className="p-4 sm:p-5">
                                        <div className="grid gap-4 lg:grid-cols-[1.1fr_0.9fr]">
                                            <div>
                                                <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">
                                                    Diagnosis utama
                                                </p>
                                                <div className="mt-1.5 rounded-2xl border border-clinical/15 bg-clinical-soft/50 p-3.5">
                                                    <p className="font-mono text-sm font-extrabold text-clinical">{record.icd10_code}</p>
                                                    <p className="mt-0.5 text-sm font-bold leading-snug text-ink">
                                                        {record.icd10_description}
                                                    </p>
                                                </div>

                                                {record.icd9_code ? (
                                                    <div className="mt-2.5 rounded-2xl border border-slate-200 bg-slate-50/70 p-3">
                                                        <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">
                                                            Tindakan
                                                        </p>
                                                        <p className="mt-1 text-xs font-semibold text-slate-700">
                                                            <span className="font-mono font-extrabold text-slate-900">{record.icd9_code}</span>{' '}
                                                            {record.icd9_description}
                                                        </p>
                                                    </div>
                                                ) : null}

                                                {record.referral_type && record.referral_type !== 'NONE' ? (
                                                    <div className="mt-2.5 rounded-2xl border border-violet-200 bg-violet-50/70 p-3">
                                                        <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-violet-700">
                                                            Rujukan
                                                        </p>
                                                        <p className="mt-1 text-xs font-semibold text-violet-950">
                                                            {record.referral_type === 'INTERN' ? 'Internal' : 'Eksternal'}
                                                            {record.referral_target ? ` · ${record.referral_target}` : ''}
                                                        </p>
                                                    </div>
                                                ) : null}
                                            </div>

                                            <div>
                                                <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">
                                                    Resep obat
                                                </p>
                                                {record.medications?.length > 0 ? (
                                                    <ul className="mt-1.5 space-y-2">
                                                        {record.medications.map((medication) => (
                                                            <MedicationItem key={medication.prescription_id} medication={medication} />
                                                        ))}
                                                    </ul>
                                                ) : (
                                                    <div className="mt-1.5 rounded-2xl border border-dashed border-slate-200 bg-white px-3 py-5 text-center">
                                                        <PillIcon size={20} className="mx-auto text-slate-300" />
                                                        <p className="mt-1 text-xs text-slate-500">Tidak ada resep pada kunjungan ini.</p>
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap gap-2 border-t border-line px-4 py-3">
                                        <Link
                                            href={`/pasien/pdf-preview?record=${record.record_id}`}
                                            className="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl bg-clinical px-3.5 text-xs font-bold text-white transition hover:bg-clinical-dark"
                                        >
                                            <FileTextIcon size={15} /> Pratinjau resume
                                        </Link>
                                        <Link
                                            href={`/pasien/paspor-qr?record=${record.record_id}`}
                                            className="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-bold text-slate-600 transition hover:border-hygiene/30 hover:text-hygiene-dark"
                                        >
                                            <QrCodeIcon size={15} /> Paspor QR
                                        </Link>
                                    </div>
                                </article>
                            </li>
                        ))}
                    </ol>
                )}

                <div className="mt-5">
                    <Pagination paginator={records} />
                </div>
            </section>
        </PatientLayout>
    );
}
