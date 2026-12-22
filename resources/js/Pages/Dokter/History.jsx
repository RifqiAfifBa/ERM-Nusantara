import { Link } from '@inertiajs/react';
import DoctorLayout from '../../Components/DoctorLayout';
import EmptyState from '../../Components/EmptyState';
import {
    CalendarIcon,
    CheckCircleIcon,
    ClipboardCheckIcon,
    FileTextIcon,
    HistoryIcon,
    PillIcon,
    StethoscopeIcon,
} from '../../Components/Icons';
import PageHeader from '../../Components/PageHeader';
import Pagination from '../../Components/Pagination';
import SectionCard from '../../Components/SectionCard';
import StatCard from '../../Components/StatCard';
import { formatDate } from '../../lib/format';

function recordActor(record) {
    return record.doctor_signature ?? record.doctor_name ?? '-';
}

export default function DokterHistory({ records, completedToday = [], stats, doctor, today }) {
    return (
        <DoctorLayout title="Riwayat Pasien" active="history" fluid>
            <PageHeader
                eyebrow={`Ruang Dokter · ${doctor?.full_name ?? ''}`}
                title="Riwayat pasien yang Anda tangani"
                description="Telusuri rekam medis yang pernah Anda simpan, serta kunjungan yang selesai hari ini."
            />

            <section className="mt-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" aria-label="Ringkasan riwayat">
                <StatCard icon={HistoryIcon} label="Total RME saya" value={stats?.totalRecords ?? 0} hint="Seluruh periode" tone="clinical" />
                <StatCard icon={CheckCircleIcon} label="Selesai hari ini" value={stats?.completedToday ?? 0} hint={today?.label ?? ''} tone="green" />
                <StatCard icon={ClipboardCheckIcon} label="Kunjungan selesai" value={completedToday.length} hint="Dapat dibuka ulang" tone="teal" />
                <StatCard icon={FileTextIcon} label="Dokumentasi" value="PDF & FHIR" hint="Tersedia per rekam medis" tone="amber" />
            </section>

            <div className="mt-6 grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <section className="min-w-0">
                    <SectionCard
                        title="Daftar rekam medis"
                        description={`${records?.total ?? 0} rekam medis tercatat atas nama dokter`}
                        icon={FileTextIcon}
                        bodyClassName="pt-4"
                    >
                        {records?.data?.length === 0 ? (
                            <EmptyState
                                icon={HistoryIcon}
                                title="Belum ada rekam medis"
                                description="Rekam medis yang Anda simpan dari pemeriksaan akan muncul di sini."
                            />
                        ) : (
                            <>
                                <div className="space-y-3">
                                    {records.data.map((record) => (
                                        <article key={record.record_id} className="rounded-2xl border border-line bg-white p-4">
                                            <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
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
                                                            {record.referral_type && record.referral_type !== 'NONE' ? (
                                                                <span className="rounded-full bg-violet-50 px-2 py-0.5 text-[0.65rem] font-bold text-violet-700">
                                                                    Rujukan {record.referral_target ?? ''}
                                                                </span>
                                                            ) : null}
                                                        </div>
                                                        <h3 className="mt-1 text-base font-extrabold leading-snug text-ink">
                                                            {record.patient?.full_name}
                                                        </h3>
                                                        <p className="mt-0.5 text-xs text-slate-500">
                                                            {record.patient?.no_rm ?? 'RM -'} · {record.patient?.nik} ·{' '}
                                                            {record.icd10_code} {record.icd10_description}
                                                        </p>
                                                        <p className="mt-0.5 text-xs text-slate-500">
                                                            {record.polyclinic_name} · {recordActor(record)}
                                                        </p>

                                                        {record.medications?.length > 0 ? (
                                                            <div className="mt-2 flex flex-wrap gap-1.5">
                                                                {record.medications.map((medication, index) => (
                                                                    <span
                                                                        key={`${record.record_id}-${index}`}
                                                                        className="inline-flex max-w-full items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-[0.7rem] font-semibold text-slate-600 ring-1 ring-inset ring-slate-200"
                                                                    >
                                                                        <PillIcon size={12} className="shrink-0 text-hygiene-dark" />
                                                                        <span className="truncate">
                                                                            {medication.name} · {medication.dosage}
                                                                        </span>
                                                                    </span>
                                                                ))}
                                                            </div>
                                                        ) : null}
                                                    </div>
                                                </div>

                                                <div className="flex shrink-0 flex-wrap gap-2 sm:flex-col">
                                                    <Link
                                                        href={`/dokter/rme/${record.encounter_id}`}
                                                        className="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl border border-clinical/20 bg-clinical-soft px-3 text-xs font-bold text-clinical transition hover:border-clinical/40"
                                                    >
                                                        <FileTextIcon size={15} /> Buka / koreksi RME
                                                    </Link>
                                                    <Link
                                                        href={`/dokter/surat-medis?record=${record.record_id}`}
                                                        className="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-3 text-xs font-bold text-amber-900 transition hover:border-amber-300"
                                                    >
                                                        <ClipboardCheckIcon size={15} /> Buat surat
                                                    </Link>
                                                    <a
                                                        href={record.pdf_url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-600 transition hover:border-clinical/30 hover:text-clinical"
                                                    >
                                                        <FileTextIcon size={15} /> Resume PDF
                                                    </a>
                                                </div>
                                            </div>
                                        </article>
                                    ))}
                                </div>
                                <Pagination paginator={records} className="mt-5" />
                            </>
                        )}
                    </SectionCard>
                </section>

                <aside className="space-y-5">
                    <section className="app-card overflow-hidden">
                        <div className="flex items-center gap-3 border-b border-line px-4 py-3.5">
                            <span className="grid h-10 w-10 place-items-center rounded-xl bg-hygiene-soft text-hygiene-dark">
                                <CalendarIcon size={19} />
                            </span>
                            <div>
                                <h2 className="text-sm font-extrabold text-ink">Selesai hari ini</h2>
                                <p className="text-xs text-slate-500">{today?.label ?? ''}</p>
                            </div>
                        </div>
                        <div className="p-4">
                            {completedToday.length === 0 ? (
                                <p className="rounded-xl bg-slate-50 px-3 py-4 text-center text-xs leading-relaxed text-slate-500">
                                    Belum ada kunjungan yang selesai hari ini.
                                </p>
                            ) : (
                                <ul className="space-y-2.5">
                                    {completedToday.map((item) => (
                                        <li
                                            key={item.appointment_id}
                                            className="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5"
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <p className="font-mono text-xs font-extrabold text-clinical">
                                                    {item.queue_number}
                                                </p>
                                                {item.is_emergency ? (
                                                    <span className="rounded-full bg-red-50 px-2 py-0.5 text-[0.65rem] font-bold text-red-700">
                                                        Darurat
                                                    </span>
                                                ) : null}
                                            </div>
                                            <p className="mt-1 text-sm font-bold text-ink">{item.patient?.full_name}</p>
                                            <p className="text-xs text-slate-500">
                                                {item.polyclinic_name} · {item.patient?.no_rm ?? 'RM -'}
                                            </p>
                                            {item.record_id ? (
                                                <Link
                                                    href={`/dokter/rme/${item.encounter_id}`}
                                                    className="mt-2 inline-flex text-xs font-bold text-clinical hover:underline"
                                                >
                                                    Buka rekam medis →
                                                </Link>
                                            ) : null}
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </section>

                    <div className="rounded-3xl border border-emerald-200/70 bg-emerald-50/70 p-4">
                        <div className="flex items-start gap-2.5">
                            <ClipboardCheckIcon size={19} className="mt-0.5 shrink-0 text-success" />
                            <p className="text-xs leading-relaxed text-emerald-950">
                                Koreksi rekam medis hanya dapat dilakukan oleh dokter pemilik kunjungan dan setiap
                                perubahan tercatat permanen di audit trail.
                            </p>
                        </div>
                    </div>
                </aside>
            </div>
        </DoctorLayout>
    );
}
