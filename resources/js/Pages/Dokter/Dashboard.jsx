import { Link, router } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import DoctorLayout from '../../Components/DoctorLayout';
import EmptyState from '../../Components/EmptyState';
import {
    AlertTriangleIcon,
    CalendarIcon,
    CheckCircleIcon,
    ClockIcon,
    ExternalLinkIcon,
    FileTextIcon,
    PhoneIcon,
    PlayIcon,
    RefreshIcon,
    SearchIcon,
    ShieldCheckIcon,
    StethoscopeIcon,
    UsersIcon,
} from '../../Components/Icons';
import PageHeader from '../../Components/PageHeader';
import SectionCard from '../../Components/SectionCard';
import StatCard from '../../Components/StatCard';
import StatusBadge from '../../Components/StatusBadge';
import { announceQueue } from '../../lib/announce';
import { formatDate, initials } from '../../lib/format';

function ActionButton({ children, onClick, disabled, tone = 'secondary', title }) {
    const base =
        'inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl px-3 text-xs font-bold transition disabled:cursor-not-allowed disabled:opacity-50';
    const tones = {
        primary: 'bg-clinical text-white shadow-sm hover:bg-clinical-dark',
        secondary: 'border border-slate-200 bg-white text-slate-600 hover:border-clinical/30 hover:text-clinical',
        danger: 'border border-orange-200 bg-orange-50 text-orange-800 hover:border-orange-300 hover:bg-orange-100',
    };

    return (
        <button type="button" onClick={onClick} disabled={disabled} title={title} className={`${base} ${tones[tone]}`}>
            {children}
        </button>
    );
}

function QueueActions({ appointment, busy, onCallNext, onStart, onRecall, onSkip }) {
    if (appointment.status === 'COMPLETED') {
        return appointment.record_id ? (
            <Link
                href={`/dokter/rme/${appointment.encounter_id}`}
                className="inline-flex min-h-[42px] items-center gap-1.5 rounded-xl border border-clinical/20 bg-clinical-soft px-3 text-xs font-bold text-clinical transition hover:border-clinical/40"
            >
                <FileTextIcon size={15} />
                Lihat RME
            </Link>
        ) : (
            <span className="text-xs font-semibold text-slate-400">RME tidak tersedia</span>
        );
    }

    if (appointment.status === 'SKIPPED' || appointment.status === 'CANCELLED') {
        return <span className="text-xs font-semibold text-slate-400">Tidak dapat dilayani</span>;
    }

    return (
        <div className="flex flex-wrap items-center justify-end gap-2">
            {appointment.status === 'WAITING' ? (
                <ActionButton tone="primary" onClick={() => onCallNext()} disabled={busy}>
                    <PlayIcon size={15} />
                    Panggil berikutnya
                </ActionButton>
            ) : null}

            {appointment.status === 'IN_PROGRESS' && appointment.record_id ? (
                <Link
                    href={`/dokter/rme/${appointment.encounter_id}`}
                    className="inline-flex min-h-[42px] items-center gap-1.5 rounded-xl border border-clinical/20 bg-clinical-soft px-3 text-xs font-bold text-clinical transition hover:border-clinical/40"
                >
                    <FileTextIcon size={15} />
                    Buka RME
                </Link>
            ) : null}

            {['WAITING', 'IN_PROGRESS'].includes(appointment.status) && !appointment.record_id ? (
                <ActionButton tone="primary" onClick={() => onStart(appointment)} disabled={busy}>
                    <StethoscopeIcon size={15} />
                    Mulai RME
                </ActionButton>
            ) : null}

            {appointment.status === 'IN_PROGRESS' ? (
                <ActionButton
                    onClick={() => onRecall(appointment)}
                    disabled={busy || !appointment.can_recall}
                    title={appointment.can_recall ? 'Panggil ulang pasien' : 'Batas panggil ulang tercapai'}
                >
                    <PhoneIcon size={15} />
                    Panggil ulang ({appointment.call_count}/3)
                </ActionButton>
            ) : null}

            {['WAITING', 'IN_PROGRESS'].includes(appointment.status) ? (
                <ActionButton
                    tone="danger"
                    onClick={() => onSkip(appointment)}
                    disabled={busy || !appointment.can_skip}
                    title={
                        appointment.can_skip
                            ? 'Tandai pasien terlewat'
                            : 'Terlewat tersedia setelah panggilan ketiga'
                    }
                >
                    Lewati
                </ActionButton>
            ) : null}
        </div>
    );
}

/**
 * Bunyikan panggilan hanya bila server benar-benar memanggil: nomor berganti atau
 * jumlah panggilan bertambah. Penolakan (flash error) tidak menimbulkan suara.
 */
function announceIfCalled(previousQueue, nextQueue) {
    if (!nextQueue) {
        return;
    }

    const isNewCall = nextQueue.appointment_id !== previousQueue?.appointment_id;
    const isRecall = !isNewCall && (nextQueue.call_count ?? 0) > (previousQueue?.call_count ?? 0);

    if (isNewCall || isRecall) {
        announceQueue({
            queueNumber: nextQueue.queue_number,
            patientName: nextQueue.patient?.full_name,
            polyclinicName: nextQueue.polyclinic_name,
        });
    }
}

export default function DokterDashboard({ doctor, stats, queues = [], currentQueue, today }) {
    const [search, setSearch] = useState('');
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        const timer = window.setInterval(() => {
            router.reload({
                only: ['queues', 'currentQueue', 'stats'],
                preserveScroll: true,
                preserveState: true,
            });
        }, 20000);

        return () => window.clearInterval(timer);
    }, []);

    const filteredQueues = useMemo(() => {
        const term = search.trim().toLowerCase();

        if (!term) {
            return queues;
        }

        return queues.filter((appointment) =>
            [
                appointment.queue_number,
                appointment.patient?.full_name,
                appointment.patient?.nik,
                appointment.patient?.no_rm,
                appointment.polyclinic_name,
            ]
                .filter(Boolean)
                .some((value) => String(value).toLowerCase().includes(term)),
        );
    }, [queues, search]);

    const postAction = (url, { announce = false } = {}) => {
        if (busy) {
            return;
        }

        const previousQueue = currentQueue;
        setBusy(true);
        router.post(
            url,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: (page) => {
                    if (announce) {
                        announceIfCalled(previousQueue, page.props.currentQueue);
                    }
                },
                onFinish: () => setBusy(false),
            },
        );
    };

    const callNext = () => postAction('/dokter/antrean/panggil', { announce: true });
    const startRme = (appointment) => postAction(`/dokter/antrean/${appointment.appointment_id}/mulai`);
    const recall = (appointment) =>
        postAction(`/dokter/antrean/${appointment.appointment_id}/panggil-ulang`, { announce: true });
    const skip = (appointment) => {
        if (window.confirm(`Tandai antrean ${appointment.queue_number} - ${appointment.patient?.full_name} sebagai terlewat?`)) {
            postAction(`/dokter/antrean/${appointment.appointment_id}/lewati`);
        }
    };

    return (
        <DoctorLayout title="Antrean & Layanan" active="dashboard" fluid>
            <PageHeader
                eyebrow={`Ruang Dokter · ${today?.label ?? formatDate(new Date(), 'full')}`}
                title="Antrean & layanan hari ini"
                description={`${doctor?.full_name ?? 'Dokter'} · ${doctor?.specialization ?? 'Praktik klinis'} · SIP ${doctor?.sip_number ?? '-'}`}
                actions={
                    <>
                        <a
                            href="/layar-antrean"
                            target="_blank"
                            rel="noreferrer"
                            className="btn-ghost min-h-[48px] text-sm"
                        >
                            <ExternalLinkIcon size={17} />
                            Layar antrean
                        </a>
                        <Link href="/dokter/akses-darurat" className="btn-secondary min-h-[48px] text-sm">
                            <ShieldCheckIcon size={17} />
                            Akses darurat
                        </Link>
                        <button
                            type="button"
                            onClick={callNext}
                            disabled={busy || Boolean(currentQueue) || stats?.waiting === 0}
                            className="btn-primary min-h-[48px] px-5 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                            title={
                                currentQueue
                                    ? 'Selesaikan pasien yang sedang dilayani terlebih dahulu'
                                    : 'Panggil antrean menunggu berikutnya'
                            }
                        >
                            <PlayIcon size={17} />
                            Panggil berikutnya
                        </button>
                    </>
                }
            />

            <section className="mt-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" aria-label="Ringkasan antrean">
                <StatCard icon={ClockIcon} label="Menunggu" value={stats?.waiting ?? 0} hint="Siap dipanggil" tone="amber" />
                <StatCard icon={StethoscopeIcon} label="Sedang dilayani" value={stats?.inProgress ?? 0} hint="Di ruang periksa" tone="clinical" />
                <StatCard icon={CheckCircleIcon} label="Selesai" value={stats?.completed ?? 0} hint="RME tersimpan" tone="green" />
                <StatCard icon={UsersIcon} label="Terlewat" value={stats?.skipped ?? 0} hint={`${stats?.todayVisits ?? 0} kunjungan hari ini`} tone="teal" />
            </section>

            <div className="mt-6 grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <section className="min-w-0">
                    <SectionCard
                        title="Daftar antrean dokter"
                        description={`${today?.label ?? ''} · hanya antrean yang ditugaskan kepada Anda`}
                        icon={CalendarIcon}
                        bodyClassName="pt-4"
                        action={
                            <div className="relative w-full min-w-[12rem] sm:w-64">
                                <SearchIcon size={17} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Cari nama, NIK, No. RM..."
                                    className="field-input min-h-[44px] pl-10 text-sm"
                                    aria-label="Cari antrean"
                                />
                            </div>
                        }
                    >
                        {queues.length === 0 ? (
                            <EmptyState
                                icon={CalendarIcon}
                                title="Belum ada antrean untuk Anda"
                                description="Antrean yang didaftarkan petugas untuk poliklinik Anda akan tampil di sini."
                            />
                        ) : filteredQueues.length === 0 ? (
                            <EmptyState
                                icon={SearchIcon}
                                title="Antrean tidak ditemukan"
                                description={`Tidak ada hasil untuk “${search}”.`}
                                action={
                                    <button type="button" onClick={() => setSearch('')} className="btn-secondary">
                                        Bersihkan pencarian
                                    </button>
                                }
                            />
                        ) : (
                            <>
                                <div className="hidden overflow-x-auto lg:block">
                                    <table className="data-table min-w-[760px]">
                                        <thead>
                                            <tr>
                                                <th>Antrean</th>
                                                <th>Pasien</th>
                                                <th>Poliklinik</th>
                                                <th>Status</th>
                                                <th className="text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {filteredQueues.map((appointment) => (
                                                <tr
                                                    key={appointment.appointment_id}
                                                    className={appointment.status === 'IN_PROGRESS' ? 'ring-2 ring-clinical/20' : ''}
                                                >
                                                    <td>
                                                        <span
                                                            className={`inline-flex flex-col items-center rounded-2xl px-3 py-2 ${
                                                                appointment.status === 'IN_PROGRESS'
                                                                    ? 'bg-clinical text-white'
                                                                    : 'bg-slate-100 text-ink'
                                                            }`}
                                                        >
                                                            <span className="text-[0.65rem] font-bold uppercase opacity-70">No.</span>
                                                            <span className="whitespace-nowrap text-lg font-extrabold tabular-nums">
                                                                {appointment.queue_number}
                                                            </span>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div className="flex items-center gap-3">
                                                            <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-hygiene-soft text-xs font-extrabold text-hygiene-dark">
                                                                {initials(appointment.patient?.full_name)}
                                                            </span>
                                                            <div className="min-w-0">
                                                                <p className="truncate font-bold text-ink">
                                                                    {appointment.patient?.full_name}
                                                                </p>
                                                                <p className="mt-0.5 font-mono text-xs text-slate-500">
                                                                    {appointment.patient?.no_rm ?? 'RM -'} · {appointment.patient?.nik}
                                                                    {appointment.patient?.age !== null
                                                                        ? ` · ${appointment.patient.age} th`
                                                                        : ''}
                                                                </p>
                                                                <div className="mt-1 flex flex-wrap gap-1.5">
                                                                    {appointment.is_emergency ? (
                                                                        <span className="inline-flex items-center gap-1 rounded-full bg-red-50 px-2 py-0.5 text-[0.65rem] font-bold text-red-700 ring-1 ring-inset ring-red-200">
                                                                            <AlertTriangleIcon size={11} /> Darurat (IGD)
                                                                        </span>
                                                                    ) : null}
                                                                    {appointment.patient?.allergy_notes ? (
                                                                        <span className="inline-flex items-center gap-1 text-xs font-semibold text-amber-700">
                                                                            <AlertTriangleIcon size={12} /> Alergi
                                                                        </span>
                                                                    ) : null}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <p className="font-semibold text-ink">{appointment.polyclinic_name}</p>
                                                        <p className="mt-0.5 text-xs text-slate-500">
                                                            Panggilan {appointment.call_count ?? 0}/3
                                                        </p>
                                                    </td>
                                                    <td>
                                                        <StatusBadge status={appointment.status} />
                                                    </td>
                                                    <td>
                                                        <QueueActions
                                                            appointment={appointment}
                                                            busy={busy}
                                                            onCallNext={callNext}
                                                            onStart={startRme}
                                                            onRecall={recall}
                                                            onSkip={skip}
                                                        />
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                <div className="space-y-3 lg:hidden">
                                    {filteredQueues.map((appointment) => (
                                        <article
                                            key={appointment.appointment_id}
                                            className={`rounded-2xl border p-4 ${
                                                appointment.status === 'IN_PROGRESS'
                                                    ? 'border-clinical/30 bg-clinical-soft/50'
                                                    : 'border-line bg-white'
                                            }`}
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="flex items-center gap-3">
                                                    <span
                                                        className={`grid h-14 w-14 place-items-center rounded-2xl text-lg font-extrabold ${
                                                            appointment.status === 'IN_PROGRESS'
                                                                ? 'bg-clinical text-white'
                                                                : 'bg-slate-100 text-ink'
                                                        }`}
                                                    >
                                                        {appointment.queue_number}
                                                    </span>
                                                    <div>
                                                        <p className="font-extrabold text-ink">
                                                            {appointment.patient?.full_name}
                                                        </p>
                                                        <p className="font-mono text-xs text-slate-500">
                                                            {appointment.patient?.no_rm ?? 'RM -'} · {appointment.patient?.nik}
                                                        </p>
                                                    </div>
                                                </div>
                                                <StatusBadge status={appointment.status} />
                                            </div>
                                            <div className="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                                <p className="font-bold text-ink">{appointment.polyclinic_name}</p>
                                                <p>Panggilan {appointment.call_count ?? 0}/3</p>
                                            </div>
                                            <div className="mt-3">
                                                <QueueActions
                                                    appointment={appointment}
                                                    busy={busy}
                                                    onCallNext={callNext}
                                                    onStart={startRme}
                                                    onRecall={recall}
                                                    onSkip={skip}
                                                />
                                            </div>
                                        </article>
                                    ))}
                                </div>
                            </>
                        )}
                    </SectionCard>
                </section>

                <aside className="space-y-5">
                    <section className="overflow-hidden rounded-3xl bg-clinical-dark p-5 text-white shadow-dock">
                        <div className="flex items-center justify-between gap-3">
                            <p className="text-xs font-extrabold uppercase tracking-[0.16em] text-white/55">
                                Pasien sedang dilayani
                            </p>
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-300/20 px-3 py-1 text-xs font-bold text-amber-100">
                                <span
                                    className={`h-1.5 w-1.5 rounded-full ${
                                        currentQueue ? 'animate-pulse bg-amber-300' : 'bg-white/40'
                                    }`}
                                />
                                {currentQueue ? 'Berlangsung' : 'Kosong'}
                            </span>
                        </div>

                        {currentQueue ? (
                            <>
                                <p className="mt-4 text-6xl font-extrabold tracking-tight">{currentQueue.queue_number}</p>
                                <p className="mt-2 text-lg font-extrabold">{currentQueue.patient?.full_name}</p>
                                <p className="mt-1 text-sm text-white/65">
                                    {currentQueue.polyclinic_name} · Panggilan {currentQueue.call_count}/3
                                </p>
                                {currentQueue.patient?.allergy_notes ? (
                                    <p className="mt-3 rounded-xl bg-amber-300/20 px-3 py-2 text-xs font-semibold text-amber-100">
                                        Alergi: {currentQueue.patient.allergy_notes}
                                    </p>
                                ) : null}
                                <div className="mt-4 grid gap-2">
                                    {currentQueue.record_id ? (
                                        <Link
                                            href={`/dokter/rme/${currentQueue.encounter_id}`}
                                            className="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-2xl bg-white px-4 text-sm font-bold text-clinical transition hover:bg-hygiene-soft"
                                        >
                                            <FileTextIcon size={18} />
                                            Buka rekam medis
                                        </Link>
                                    ) : (
                                        <button
                                            type="button"
                                            onClick={() => startRme(currentQueue)}
                                            disabled={busy}
                                            className="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-2xl bg-white px-4 text-sm font-bold text-clinical transition hover:bg-hygiene-soft disabled:opacity-50"
                                        >
                                            <StethoscopeIcon size={18} />
                                            Mulai pemeriksaan &amp; RME
                                        </button>
                                    )}
                                    <div className="grid grid-cols-2 gap-2">
                                        <button
                                            type="button"
                                            onClick={() => recall(currentQueue)}
                                            disabled={busy || !currentQueue.can_recall}
                                            className="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3 text-xs font-bold text-white transition hover:bg-white/20 disabled:cursor-not-allowed disabled:opacity-40"
                                        >
                                            <PhoneIcon size={15} />
                                            Panggil ulang
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => skip(currentQueue)}
                                            disabled={busy || !currentQueue.can_skip}
                                            title={
                                                currentQueue.can_skip
                                                    ? 'Tandai terlewat'
                                                    : 'Tersedia setelah panggilan ketiga'
                                            }
                                            className="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3 text-xs font-bold text-white transition hover:bg-white/20 disabled:cursor-not-allowed disabled:opacity-40"
                                        >
                                            Lewati
                                        </button>
                                    </div>
                                </div>
                            </>
                        ) : (
                            <>
                                <p className="mt-4 text-2xl font-extrabold leading-snug">Belum ada pasien di ruang periksa.</p>
                                <p className="mt-2 text-sm leading-relaxed text-white/65">
                                    Tekan panggil berikutnya untuk memanggil antrean menunggu paling awal.
                                </p>
                            </>
                        )}
                    </section>

                    <section className="app-card p-5">
                        <div className="flex items-center gap-3">
                            <span className="grid h-11 w-11 place-items-center rounded-2xl bg-hygiene-soft text-hygiene-dark">
                                <StethoscopeIcon size={21} />
                            </span>
                            <div>
                                <h2 className="text-base font-extrabold text-ink">Profil praktik</h2>
                                <p className="text-xs text-slate-500">Terverifikasi di SIMRS</p>
                            </div>
                        </div>
                        <dl className="mt-4 space-y-2.5 text-sm">
                            <div className="flex items-start justify-between gap-3">
                                <dt className="text-slate-500">Nama</dt>
                                <dd className="text-right font-bold text-ink">{doctor?.full_name}</dd>
                            </div>
                            <div className="flex items-start justify-between gap-3">
                                <dt className="text-slate-500">Spesialisasi</dt>
                                <dd className="text-right font-semibold text-ink">{doctor?.specialization ?? '-'}</dd>
                            </div>
                            <div className="flex items-start justify-between gap-3">
                                <dt className="text-slate-500">SIP</dt>
                                <dd className="text-right font-mono text-xs font-semibold text-ink">{doctor?.sip_number ?? '-'}</dd>
                            </div>
                            <div className="flex items-start justify-between gap-3">
                                <dt className="text-slate-500">STR</dt>
                                <dd className="text-right font-mono text-xs font-semibold text-ink">{doctor?.str_number ?? '-'}</dd>
                            </div>
                        </dl>
                        <div className="mt-4 flex flex-wrap gap-1.5">
                            {(doctor?.polyclinics ?? []).map((polyclinic) => (
                                <span
                                    key={polyclinic}
                                    className="rounded-full bg-slate-100 px-2.5 py-1 text-[0.7rem] font-bold text-slate-600"
                                >
                                    {polyclinic}
                                </span>
                            ))}
                        </div>
                        <button
                            type="button"
                            onClick={() => router.reload({ only: ['queues', 'currentQueue', 'stats'] })}
                            className="btn-secondary mt-4 w-full text-sm"
                        >
                            <RefreshIcon size={17} /> Muat ulang antrean
                        </button>
                    </section>

                    <div className="rounded-3xl border border-emerald-200/70 bg-emerald-50/70 p-4">
                        <div className="flex items-start gap-2.5">
                            <ShieldCheckIcon size={19} className="mt-0.5 shrink-0 text-success" />
                            <p className="text-xs leading-relaxed text-emerald-950">
                                Batas panggil ulang adalah 3 kali. Setelah itu Anda dapat menandai antrean terlewat agar
                                pasien berikutnya maju. Semua panggilan tercatat di audit trail.
                            </p>
                        </div>
                    </div>
                </aside>
            </div>
        </DoctorLayout>
    );
}
