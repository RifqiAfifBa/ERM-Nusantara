import { Link, router, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import AdminLayout from '../../Components/AdminLayout';
import DrawOutlineButton from '../../Components/DrawOutlineButton';
import EmptyState from '../../Components/EmptyState';
import Field from '../../Components/Field';
import {
    ActivityIcon,
    AlertTriangleIcon,
    ArrowRightIcon,
    CalendarIcon,
    CheckCircleIcon,
    ClipboardCheckIcon,
    ClipboardIcon,
    ClockIcon,
    ExternalLinkIcon,
    FileTextIcon,
    KeyIcon,
    PlayIcon,
    PlusIcon,
    SearchIcon,
    ShieldCheckIcon,
    StethoscopeIcon,
    UsersIcon,
    XCircleIcon,
} from '../../Components/Icons';
import Modal from '../../Components/Modal';
import PageHeader from '../../Components/PageHeader';
import SectionCard from '../../Components/SectionCard';
import StatCard from '../../Components/StatCard';
import StatusBadge from '../../Components/StatusBadge';
import { formatDateTime, initials } from '../../lib/format';

function ageFromBirthDate(value) {
    if (!value) {
        return null;
    }

    const birthDate = new Date(`${value}T00:00:00`);

    if (Number.isNaN(birthDate.getTime())) {
        return null;
    }

    const now = new Date();
    let age = now.getFullYear() - birthDate.getFullYear();
    const monthDiff = now.getMonth() - birthDate.getMonth();

    if (monthDiff < 0 || (monthDiff === 0 && now.getDate() < birthDate.getDate())) {
        age -= 1;
    }

    return age >= 0 ? age : null;
}

function birthDateFromNik(nik) {
    if (!/^\d{16}$/.test(nik)) {
        return '';
    }

    let day = Number(nik.slice(6, 8));
    const month = Number(nik.slice(8, 10));
    const shortYear = Number(nik.slice(10, 12));

    if (day > 40) {
        day -= 40;
    }

    if (day < 1 || day > 31 || month < 1 || month > 12) {
        return '';
    }

    const currentShortYear = new Date().getFullYear() % 100;
    const year = shortYear > currentShortYear ? 1900 + shortYear : 2000 + shortYear;
    const candidate = new Date(year, month - 1, day);

    if (candidate.getMonth() !== month - 1 || candidate.getDate() !== day) {
        return '';
    }

    return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
}

function QueueActions({ appointment, onCancel }) {
    const canCancel = ['WAITING', 'IN_PROGRESS'].includes(appointment.status);

    return (
        <div className="flex flex-wrap items-center gap-2">
            {appointment.record_id ? (
                <Link
                    href={`/admin/rme/edit/${appointment.record_id}`}
                    className="inline-flex min-h-[42px] items-center gap-1.5 rounded-xl border border-clinical/20 bg-clinical-soft px-3 text-xs font-bold text-clinical transition hover:border-clinical/40"
                >
                    <FileTextIcon size={15} />
                    Lihat RME
                </Link>
            ) : ['WAITING', 'IN_PROGRESS'].includes(appointment.status) ? (
                <Link
                    href={`/admin/rme/${appointment.appointment_id}`}
                    className="inline-flex min-h-[42px] items-center gap-1.5 rounded-xl bg-clinical px-3 text-xs font-bold text-white shadow-sm transition hover:bg-clinical-dark"
                >
                    <StethoscopeIcon size={15} />
                    {appointment.status === 'IN_PROGRESS' ? 'Lanjutkan' : 'Periksa'}
                </Link>
            ) : (
                <span className="text-xs font-semibold text-slate-400">Tidak ada RME</span>
            )}

            {canCancel ? (
                <button
                    type="button"
                    onClick={() => onCancel(appointment)}
                    className="inline-flex min-h-[42px] items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700"
                >
                    <XCircleIcon size={15} />
                    Batalkan
                </button>
            ) : null}
        </div>
    );
}

export default function AdminDashboard({ stats, queues, currentQueue, polyclinics, today }) {
    const [registrationOpen, setRegistrationOpen] = useState(false);
    const [search, setSearch] = useState('');
    const [calling, setCalling] = useState(false);
    const [cancelTarget, setCancelTarget] = useState(null);
    const [cancelling, setCancelling] = useState(false);
    const [lookup, setLookup] = useState(null);
    const [resetOpen, setResetOpen] = useState(false);
    const [resetQuery, setResetQuery] = useState('');
    const [resetResults, setResetResults] = useState([]);
    const [resetSearching, setResetSearching] = useState(false);
    const [resetTarget, setResetTarget] = useState(null);
    const [resetting, setResetting] = useState(false);

    const firstPolyclinic = polyclinics?.[0];

    const form = useForm({
        nik: '',
        full_name: '',
        birth_date: '',
        phone_number: '',
        polyclinic_name: firstPolyclinic?.name ?? '',
        doctor_name: firstPolyclinic?.doctors?.[0] ?? '',
    });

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
                appointment.polyclinic_name,
                appointment.doctor_name,
            ]
                .filter(Boolean)
                .some((value) => String(value).toLowerCase().includes(term)),
        );
    }, [queues, search]);

    const polyclinicSummary = useMemo(() => {
        return (polyclinics ?? []).map((polyclinic) => ({
            ...polyclinic,
            count: queues.filter((appointment) => appointment.polyclinic_name === polyclinic.name).length,
            waiting: queues.filter(
                (appointment) =>
                    appointment.polyclinic_name === polyclinic.name &&
                    ['WAITING', 'IN_PROGRESS'].includes(appointment.status),
            ).length,
        }));
    }, [polyclinics, queues]);

    const selectedPolyclinic = polyclinics?.find(
        (polyclinic) => polyclinic.name === form.data.polyclinic_name,
    );

    const callNext = () => {
        if (calling || currentQueue || stats.waitingQueue === 0) {
            return;
        }

        setCalling(true);
        router.post(
            '/admin/antrean/panggil',
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => setCalling(false),
            },
        );
    };

    useEffect(() => {
        const onShortcut = (event) => {
            if (event.altKey && event.key.toLowerCase() === 'n') {
                event.preventDefault();
                callNext();
            }
        };

        window.addEventListener('keydown', onShortcut);

        return () => window.removeEventListener('keydown', onShortcut);
    });

    useEffect(() => {
        if (!registrationOpen || form.data.nik.length !== 16) {
            return undefined;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            setLookup({ status: 'loading', patients: [] });

            try {
                const response = await fetch(
                    `/admin/pasien/cari?q=${encodeURIComponent(form.data.nik)}`,
                    {
                        signal: controller.signal,
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    },
                );

                if (!response.ok) {
                    throw new Error('Pencarian gagal');
                }

                const payload = await response.json();
                setLookup({
                    status: payload.patients.length > 0 ? 'found' : 'empty',
                    patients: payload.patients,
                });
            } catch (error) {
                if (error.name !== 'AbortError') {
                    setLookup({ status: 'error', patients: [] });
                }
            }
        }, 450);

        return () => {
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [form.data.nik, registrationOpen]);

    useEffect(() => {
        const term = resetQuery.trim();

        if (!resetOpen || resetTarget || term.length < 2) {
            setResetResults([]);
            setResetSearching(false);
            return undefined;
        }

        let active = true;
        const controller = new AbortController();
        setResetSearching(true);

        const timer = window.setTimeout(async () => {
            try {
                const response = await fetch(
                    `/admin/pasien/cari?q=${encodeURIComponent(term)}`,
                    {
                        signal: controller.signal,
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    },
                );

                if (!response.ok) {
                    throw new Error('Pencarian gagal');
                }

                const payload = await response.json();

                if (active) {
                    setResetResults(Array.isArray(payload.patients) ? payload.patients : []);
                }
            } catch (error) {
                if (active && error.name !== 'AbortError') {
                    setResetResults([]);
                }
            } finally {
                if (active) {
                    setResetSearching(false);
                }
            }
        }, 350);

        return () => {
            active = false;
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [resetOpen, resetQuery, resetTarget]);

    const openRegistration = () => {
        form.reset();
        form.clearErrors();
        setLookup(null);
        setRegistrationOpen(true);
    };

    const closeRegistration = () => {
        if (form.processing) {
            return;
        }

        setRegistrationOpen(false);
        setLookup(null);
    };

    const openReset = () => {
        setResetQuery('');
        setResetResults([]);
        setResetTarget(null);
        setResetOpen(true);
    };

    const closeReset = () => {
        if (resetting) {
            return;
        }

        setResetOpen(false);
        setResetQuery('');
        setResetResults([]);
        setResetTarget(null);
    };

    const confirmReset = () => {
        if (!resetTarget || resetting) {
            return;
        }

        setResetting(true);
        router.post(
            `/admin/pasien/${resetTarget.patient_id}/reset-password`,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setResetOpen(false);
                    setResetQuery('');
                    setResetResults([]);
                    setResetTarget(null);
                },
                onFinish: () => setResetting(false),
            },
        );
    };

    const handleNikChange = (value) => {
        const nik = value.replace(/\D/g, '').slice(0, 16);
        const nextData = { ...form.data, nik };

        if (nik.length === 16 && !form.data.birth_date) {
            const derivedBirthDate = birthDateFromNik(nik);

            if (derivedBirthDate) {
                nextData.birth_date = derivedBirthDate;
            }
        }

        form.setData(nextData);

        if (nik.length < 16) {
            setLookup(null);
        }
    };

    const selectPatient = (patient) => {
        const polyclinic = polyclinics?.find(
            (item) => item.name === form.data.polyclinic_name,
        );

        form.setData({
            ...form.data,
            nik: patient.nik,
            full_name: patient.full_name,
            birth_date: patient.birth_date ?? '',
            phone_number: patient.phone_number ?? '',
            doctor_name: polyclinic?.doctors?.[0] ?? form.data.doctor_name,
        });
        setLookup(null);
    };

    const changePolyclinic = (name) => {
        const polyclinic = polyclinics?.find((item) => item.name === name);

        form.setData({
            ...form.data,
            polyclinic_name: name,
            doctor_name: polyclinic?.doctors?.[0] ?? '',
        });
    };

    const submitRegistration = (event) => {
        event.preventDefault();
        form.post('/admin/pendaftaran', {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                setRegistrationOpen(false);
                setLookup(null);
                form.reset();
            },
        });
    };

    const confirmCancel = () => {
        if (!cancelTarget || cancelling) {
            return;
        }

        setCancelling(true);
        router.post(
            `/admin/antrean/${cancelTarget.appointment_id}/batal`,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => {
                    setCancelling(false);
                    setCancelTarget(null);
                },
            },
        );
    };

    const activeRecordLink = currentQueue
        ? currentQueue.record_id
            ? `/admin/rme/edit/${currentQueue.record_id}`
            : `/admin/rme/${currentQueue.appointment_id}`
        : null;

    return (
        <AdminLayout title="Operasional Hari Ini" active="dashboard" fluid>
            <PageHeader
                eyebrow={`Ruang Petugas · ${today.label}`}
                title="Operasional hari ini"
                description="Pantau antrean, panggil pasien, dan lengkapi rekam medis dari satu layar kerja."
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
                        <DrawOutlineButton
                            variant="primary"
                            onClick={callNext}
                            loading={calling}
                            disabled={calling || Boolean(currentQueue) || stats.waitingQueue === 0}
                            className="min-h-[48px] px-5 text-sm"
                            title="Panggil antrean berikutnya (Alt+N)"
                        >
                            <PlayIcon size={17} />
                            Panggil berikutnya
                            <kbd className="ml-1 hidden rounded-md border border-current px-1.5 py-0.5 text-[0.65rem] font-semibold opacity-70 lg:inline">
                                Alt+N
                            </kbd>
                        </DrawOutlineButton>
                        <button type="button" onClick={openRegistration} className="btn-secondary min-h-[48px] text-sm">
                            <PlusIcon size={18} />
                            Daftarkan pasien
                        </button>
                    </>
                }
            />

            <section className="mt-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" aria-label="Ringkasan hari ini">
                <StatCard icon={UsersIcon} label="Total pasien" value={stats.totalPatients} hint="Terdaftar di fasilitas" tone="clinical" />
                <StatCard icon={CalendarIcon} label="Kunjungan hari ini" value={stats.todayVisits} hint="Termasuk selesai dan batal" tone="teal" />
                <StatCard icon={ClockIcon} label="Antrean menunggu" value={stats.waitingQueue} hint="Siap dipanggil" tone="amber" />
                <StatCard icon={ClipboardCheckIcon} label="RME selesai" value={stats.completedRecords} hint="Tersimpan hari ini" tone="green" />
            </section>

            <div className="mt-6 grid gap-5 xl:grid-cols-3">
                <div className="min-w-0 xl:col-span-2">
                    <SectionCard
                        title="Antrean hari ini"
                        description={`${today.label} · ${queues.length} kunjungan tercatat`}
                        icon={ClipboardIcon}
                        bodyClassName="pt-4"
                        action={
                            <div className="relative w-full min-w-[13rem] sm:w-64">
                                <SearchIcon size={17} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Cari nama, NIK, antrean..."
                                    className="field-input min-h-[44px] pl-10 text-sm"
                                    aria-label="Cari antrean hari ini"
                                />
                            </div>
                        }
                    >
                        {queues.length === 0 ? (
                            <EmptyState
                                icon={CalendarIcon}
                                title="Belum ada antrean hari ini"
                                description="Daftarkan pasien pertama untuk memulai alur pelayanan rawat jalan."
                                action={
                                    <button type="button" onClick={openRegistration} className="btn-primary">
                                        <PlusIcon size={18} /> Daftarkan pasien
                                    </button>
                                }
                            />
                        ) : filteredQueues.length === 0 ? (
                            <EmptyState
                                icon={SearchIcon}
                                title="Antrean tidak ditemukan"
                                description={`Tidak ada hasil untuk “${search}”. Coba nama, NIK, atau nomor antrean lain.`}
                                action={
                                    <button type="button" onClick={() => setSearch('')} className="btn-secondary">
                                        Bersihkan pencarian
                                    </button>
                                }
                            />
                        ) : (
                            <>
                                <div className="hidden overflow-x-auto lg:block">
                                    <table className="data-table min-w-[640px] [&_td]:px-2.5 [&_th]:px-2.5">
                                        <thead>
                                            <tr>
                                                <th>Antrean</th>
                                                <th>Pasien</th>
                                                <th>Poliklinik &amp; dokter</th>
                                                <th>Status</th>
                                                <th className="text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {filteredQueues.map((appointment) => {
                                                const isCurrent = appointment.status === 'IN_PROGRESS';
                                                const age = ageFromBirthDate(appointment.patient?.birth_date);

                                                return (
                                                    <tr key={appointment.appointment_id} className={isCurrent ? 'ring-2 ring-clinical/20' : ''}>
                                                        <td>
                                                            <div className={`inline-flex min-w-[4.8rem] flex-col items-center rounded-2xl px-3 py-2 ${isCurrent ? 'bg-clinical text-white' : 'bg-slate-100 text-ink'}`}>
                                                                <span className="text-xs font-bold opacity-70">No.</span>
                                                                <span className="whitespace-nowrap tabular-nums text-lg font-extrabold">{appointment.queue_number}</span>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div className="flex items-center gap-3">
                                                                <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-hygiene-soft text-xs font-extrabold text-hygiene-dark">
                                                                    {initials(appointment.patient?.full_name)}
                                                                </span>
                                                                <div className="min-w-0">
                                                                    <p className="truncate font-bold text-ink">{appointment.patient?.full_name}</p>
                                                                    <p className="mt-0.5 font-mono text-xs text-slate-500">
                                                                        {appointment.patient?.nik}
                                                                        {age !== null ? ` · ${age} th` : ''}
                                                                    </p>
                                                                    {appointment.patient?.allergy_notes ? (
                                                                        <p className="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-amber-700">
                                                                            <AlertTriangleIcon size={12} /> Alergi
                                                                        </p>
                                                                    ) : null}
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <p className="font-semibold text-ink">{appointment.polyclinic_name}</p>
                                                            <p className="mt-0.5 text-xs text-slate-500">{appointment.doctor_name}</p>
                                                        </td>
                                                        <td>
                                                            <StatusBadge status={appointment.status} />
                                                        </td>
                                                        <td>
                                                            <div className="flex justify-end">
                                                                <QueueActions appointment={appointment} onCancel={setCancelTarget} />
                                                            </div>
                                                        </td>
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                </div>

                                <div className="space-y-3 lg:hidden">
                                    {filteredQueues.map((appointment) => {
                                        const isCurrent = appointment.status === 'IN_PROGRESS';
                                        const age = ageFromBirthDate(appointment.patient?.birth_date);

                                        return (
                                            <article
                                                key={appointment.appointment_id}
                                                className={`rounded-2xl border p-4 ${
                                                    isCurrent ? 'border-clinical/30 bg-clinical-soft/50' : 'border-line bg-white'
                                                }`}
                                            >
                                                <div className="flex items-start justify-between gap-3">
                                                    <div className="flex items-center gap-3">
                                                        <span className={`grid h-14 w-14 place-items-center rounded-2xl text-lg font-extrabold ${isCurrent ? 'bg-clinical text-white' : 'bg-slate-100 text-ink'}`}>
                                                            {appointment.queue_number}
                                                        </span>
                                                        <div>
                                                            <p className="font-extrabold text-ink">{appointment.patient?.full_name}</p>
                                                            <p className="font-mono text-xs text-slate-500">
                                                                {appointment.patient?.nik}{age !== null ? ` · ${age} th` : ''}
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <StatusBadge status={appointment.status} />
                                                </div>
                                                <div className="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                                    <p className="font-bold text-ink">{appointment.polyclinic_name}</p>
                                                    <p>{appointment.doctor_name}</p>
                                                </div>
                                                <div className="mt-3">
                                                    <QueueActions appointment={appointment} onCancel={setCancelTarget} />
                                                </div>
                                            </article>
                                        );
                                    })}
                                </div>
                            </>
                        )}
                    </SectionCard>
                </div>

                <aside className="space-y-5">
                    <section className={`overflow-hidden rounded-3xl p-5 text-white shadow-dock ${currentQueue ? 'bg-clinical-dark' : 'bg-gradient-to-br from-clinical to-clinical-dark'}`}>
                        <div className="relative">
                            <div className="absolute -right-12 -top-12 h-40 w-40 rounded-full bg-hygiene/20 blur-2xl" aria-hidden="true" />
                            <div className="flex items-center justify-between gap-3">
                                <p className="text-xs font-extrabold uppercase tracking-[0.16em] text-white/55">
                                    Panggilan saat ini
                                </p>
                                <span className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold ${currentQueue ? 'bg-amber-300/20 text-amber-100' : 'bg-white/10 text-white/65'}`}>
                                    <span className={`h-1.5 w-1.5 rounded-full ${currentQueue ? 'animate-pulse bg-amber-300' : 'bg-white/40'}`} />
                                    {currentQueue ? 'Berlangsung' : 'Kosong'}
                                </span>
                            </div>

                            {currentQueue ? (
                                <>
                                    <p className="mt-4 text-6xl font-extrabold tracking-tight">{currentQueue.queue_number}</p>
                                    <p className="mt-2 text-lg font-extrabold">{currentQueue.patient?.full_name}</p>
                                    <p className="mt-1 text-sm text-white/65">
                                        {currentQueue.polyclinic_name} &middot; {currentQueue.doctor_name}
                                    </p>
                                    <Link
                                        href={activeRecordLink}
                                        className="mt-5 inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-2xl bg-white px-4 text-sm font-bold text-clinical transition hover:bg-hygiene-soft"
                                    >
                                        <StethoscopeIcon size={18} />
                                        Buka rekam medis
                                        <ArrowRightIcon size={16} />
                                    </Link>
                                </>
                            ) : (
                                <>
                                    <p className="mt-4 text-2xl font-extrabold leading-snug">
                                        Ruang tunggu sedang tenang.
                                    </p>
                                    <p className="mt-2 text-sm leading-relaxed text-white/65">
                                        Panggil antrean berikutnya saat petugas ruang periksa siap menerima pasien.
                                    </p>
                                    <button
                                        type="button"
                                        onClick={callNext}
                                        disabled={calling || stats.waitingQueue === 0}
                                        className="mt-5 inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-2xl bg-white px-4 text-sm font-bold text-clinical transition hover:bg-hygiene-soft disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <PlayIcon size={17} />
                                        {stats.waitingQueue === 0 ? 'Tidak ada antrean' : 'Panggil berikutnya'}
                                    </button>
                                </>
                            )}
                        </div>
                    </section>

                    <section className="app-card p-5">
                        <div className="flex items-center gap-3">
                            <span className="grid h-11 w-11 place-items-center rounded-2xl bg-hygiene-soft text-hygiene-dark">
                                <PlusIcon size={21} />
                            </span>
                            <div>
                                <h2 className="text-base font-extrabold text-ink">Pendaftaran cepat</h2>
                                <p className="text-xs text-slate-500">Pasien baru atau kunjungan ulang</p>
                            </div>
                        </div>
                        <p className="mt-3 text-sm leading-relaxed text-slate-600">
                            Cari NIK di arsip, lengkapi identitas, lalu pilih poliklinik. Nomor antrean dibuat otomatis.
                        </p>
                        <button type="button" onClick={openRegistration} className="btn-primary mt-4 w-full">
                            <PlusIcon size={18} /> Daftarkan pasien
                        </button>
                        <button
                            type="button"
                            onClick={openReset}
                            className="btn-ghost mt-2 w-full border border-line bg-white text-sm"
                        >
                            <KeyIcon size={18} /> Reset password pasien
                        </button>
                        <p className="mt-3 text-center text-[0.7rem] text-slate-400">
                            Data identitas hanya dapat diubah petugas.
                        </p>
                    </section>

                    <section className="app-card p-5">
                        <div className="flex items-center gap-3">
                            <span className="grid h-11 w-11 place-items-center rounded-2xl bg-clinical-soft text-clinical">
                                <ActivityIcon size={21} />
                            </span>
                            <div>
                                <h2 className="text-base font-extrabold text-ink">Beban poliklinik</h2>
                                <p className="text-xs text-slate-500">Kunjungan hari ini</p>
                            </div>
                        </div>
                        <ul className="mt-4 space-y-2.5">
                            {polyclinicSummary.map((polyclinic) => (
                                <li key={polyclinic.name} className="flex items-center gap-3">
                                    <span className="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-slate-100 text-xs font-extrabold text-slate-600">
                                        {polyclinic.letter}
                                    </span>
                                    <span className="min-w-0 flex-1 truncate text-sm font-semibold text-slate-700">
                                        {polyclinic.name}
                                    </span>
                                    <span className="text-xs font-bold text-slate-500">
                                        {polyclinic.count} <span className="font-medium text-slate-400">({polyclinic.waiting} aktif)</span>
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>

                    <div className="rounded-3xl border border-emerald-200/70 bg-emerald-50/70 p-4">
                        <div className="flex items-start gap-2.5">
                            <ShieldCheckIcon size={19} className="mt-0.5 shrink-0 text-success" />
                            <p className="text-xs leading-relaxed text-emerald-950">
                                Setiap pembukaan rekam medis, resep, dan ekspor dokumen tercatat permanen pada audit trail.
                            </p>
                        </div>
                    </div>
                </aside>
            </div>

            <Modal
                open={registrationOpen}
                onClose={closeRegistration}
                title="Pendaftaran pasien"
                description="Cari NIK terlebih dahulu. Jika belum ada, lengkapi data untuk membuat akun portal pasien."
                size="lg"
            >
                <form onSubmit={submitRegistration} className="space-y-5" noValidate>
                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field
                            label="NIK"
                            htmlFor="registration-nik"
                            required
                            error={form.errors.nik}
                            hint="16 digit. Pencarian arsip berjalan otomatis."
                            className="sm:col-span-2"
                        >
                            <div className="relative">
                                <SearchIcon size={19} className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="registration-nik"
                                    type="text"
                                    inputMode="numeric"
                                    value={form.data.nik}
                                    onChange={(event) => handleNikChange(event.target.value)}
                                    placeholder="Masukkan NIK 16 digit"
                                    maxLength={16}
                                    autoComplete="off"
                                    aria-invalid={form.errors.nik ? true : undefined}
                                    className={`field-input pl-11 font-mono tracking-wide ${
                                        form.errors.nik ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : ''
                                    }`}
                                />
                                {lookup?.status === 'loading' ? (
                                    <span className="absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin rounded-full border-2 border-clinical border-r-transparent" aria-label="Mencari data pasien" />
                                ) : null}
                            </div>
                        </Field>
                    </div>

                    {lookup ? (
                        <div className="rounded-2xl border border-slate-200 bg-slate-50/80 p-3">
                            {lookup.status === 'loading' ? (
                                <p className="text-sm text-slate-500">Mencari arsip pasien...</p>
                            ) : null}
                            {lookup.status === 'error' ? (
                                <p className="text-sm font-semibold text-amber-800">
                                    Pencarian sedang tidak tersedia. Anda tetap dapat melengkapi data secara manual.
                                </p>
                            ) : null}
                            {lookup.status === 'empty' ? (
                                <p className="text-sm font-semibold text-slate-600">
                                    NIK belum terdaftar. Form ini akan membuat data pasien dan akun portal baru.
                                </p>
                            ) : null}
                            {lookup.status === 'found' ? (
                                <div>
                                    <p className="text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                                        Pasien ditemukan
                                    </p>
                                    <div className="mt-2 space-y-2">
                                        {lookup.patients.map((patient) => (
                                            <button
                                                key={patient.patient_id}
                                                type="button"
                                                onClick={() => selectPatient(patient)}
                                                className="flex w-full items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3 text-left transition hover:border-clinical/30 hover:bg-clinical-soft/40"
                                            >
                                                <span className="min-w-0">
                                                    <span className="block text-sm font-bold text-ink">{patient.full_name}</span>
                                                    <span className="mt-0.5 block font-mono text-xs text-slate-500">{patient.nik}</span>
                                                    {patient.allergy_notes ? (
                                                        <span className="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-amber-700">
                                                            <AlertTriangleIcon size={12} /> {patient.allergy_notes}
                                                        </span>
                                                    ) : null}
                                                </span>
                                                <span className="shrink-0 text-xs font-bold text-clinical">Gunakan</span>
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            ) : null}
                        </div>
                    ) : null}

                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field
                            label="Nama lengkap"
                            htmlFor="registration-name"
                            required
                            error={form.errors.full_name}
                        >
                            <input
                                id="registration-name"
                                type="text"
                                value={form.data.full_name}
                                onChange={(event) => form.setData('full_name', event.target.value)}
                                placeholder="Sesuai KTP"
                                autoComplete="name"
                                aria-invalid={form.errors.full_name ? true : undefined}
                                className={`field-input ${form.errors.full_name ? 'border-red-400' : ''}`}
                            />
                        </Field>

                        <Field
                            label="Tanggal lahir"
                            htmlFor="registration-birth-date"
                            required
                            error={form.errors.birth_date}
                        >
                            <input
                                id="registration-birth-date"
                                type="date"
                                value={form.data.birth_date}
                                onChange={(event) => form.setData('birth_date', event.target.value)}
                                max={new Date().toISOString().slice(0, 10)}
                                aria-invalid={form.errors.birth_date ? true : undefined}
                                className={`field-input ${form.errors.birth_date ? 'border-red-400' : ''}`}
                            />
                        </Field>

                        <Field
                            label="Nomor WhatsApp"
                            htmlFor="registration-phone"
                            required
                            error={form.errors.phone_number}
                            hint="Contoh: 081234567890"
                        >
                            <input
                                id="registration-phone"
                                type="tel"
                                inputMode="tel"
                                value={form.data.phone_number}
                                onChange={(event) => form.setData('phone_number', event.target.value)}
                                placeholder="08xxxxxxxxxx"
                                autoComplete="tel"
                                aria-invalid={form.errors.phone_number ? true : undefined}
                                className={`field-input ${form.errors.phone_number ? 'border-red-400' : ''}`}
                            />
                        </Field>

                        <Field
                            label="Poliklinik"
                            htmlFor="registration-polyclinic"
                            required
                            error={form.errors.polyclinic_name}
                        >
                            <select
                                id="registration-polyclinic"
                                value={form.data.polyclinic_name}
                                onChange={(event) => changePolyclinic(event.target.value)}
                                className={`field-input ${form.errors.polyclinic_name ? 'border-red-400' : ''}`}
                            >
                                {(polyclinics ?? []).map((polyclinic) => (
                                    <option key={polyclinic.name} value={polyclinic.name}>
                                        {polyclinic.letter} · {polyclinic.name}
                                    </option>
                                ))}
                            </select>
                        </Field>

                        <Field
                            label="Dokter tujuan"
                            htmlFor="registration-doctor"
                            required
                            error={form.errors.doctor_name}
                            className="sm:col-span-2"
                        >
                            <select
                                id="registration-doctor"
                                value={form.data.doctor_name}
                                onChange={(event) => form.setData('doctor_name', event.target.value)}
                                className={`field-input ${form.errors.doctor_name ? 'border-red-400' : ''}`}
                            >
                                {(selectedPolyclinic?.doctors ?? []).map((doctor) => (
                                    <option key={doctor} value={doctor}>
                                        {doctor}
                                    </option>
                                ))}
                            </select>
                            {selectedPolyclinic?.description ? (
                                <p className="mt-1.5 text-xs leading-relaxed text-slate-500">
                                    {selectedPolyclinic.description}
                                </p>
                            ) : null}
                        </Field>
                    </div>

                    {form.hasErrors ? (
                        <div className="flex items-start gap-2 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
                            <AlertTriangleIcon size={18} className="mt-0.5 shrink-0" />
                            Periksa kembali data yang ditandai. Pastikan NIK belum memiliki antrean aktif pada poliklinik yang sama hari ini.
                        </div>
                    ) : null}

                    <div className="flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:justify-end">
                        <button type="button" onClick={closeRegistration} className="btn-ghost" disabled={form.processing}>
                            Batal
                        </button>
                        <DrawOutlineButton
                            type="submit"
                            loading={form.processing}
                            disabled={form.processing}
                            className="sm:min-w-[13rem]"
                        >
                            <CheckCircleIcon size={19} />
                            Simpan pendaftaran
                        </DrawOutlineButton>
                    </div>
                </form>
            </Modal>

            <Modal
                open={Boolean(cancelTarget)}
                onClose={() => (cancelling ? null : setCancelTarget(null))}
                title="Batalkan antrean?"
                description="Tindakan ini akan menandai kunjungan sebagai dibatalkan dan tercatat di audit trail."
                size="sm"
            >
                {cancelTarget ? (
                    <div>
                        <div className="rounded-2xl border border-red-100 bg-red-50 p-4">
                            <p className="text-sm font-bold text-red-950">
                                {cancelTarget.queue_number} · {cancelTarget.patient?.full_name}
                            </p>
                            <p className="mt-1 text-sm text-red-800">
                                {cancelTarget.polyclinic_name} · {cancelTarget.doctor_name}
                            </p>
                        </div>
                        <div className="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                className="btn-ghost"
                                onClick={() => setCancelTarget(null)}
                                disabled={cancelling}
                            >
                                Kembali
                            </button>
                            <button
                                type="button"
                                onClick={confirmCancel}
                                disabled={cancelling}
                                className="btn-danger min-h-[48px] border-red-700 bg-red-700 text-white hover:bg-red-800"
                            >
                                {cancelling ? (
                                    <span className="h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" />
                                ) : (
                                    <XCircleIcon size={18} />
                                )}
                                Ya, batalkan
                            </button>
                        </div>
                    </div>
                ) : null}
            </Modal>

            <Modal
                open={resetOpen}
                onClose={closeReset}
                title="Reset password pasien"
                description="Gunakan hanya setelah identitas fisik pasien diverifikasi di loket."
                size="md"
            >
                {resetTarget ? (
                    <div>
                        <div className="rounded-2xl border border-clinical/15 bg-clinical-soft/60 p-4">
                            <div className="flex items-start gap-3">
                                <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-clinical text-sm font-extrabold text-white">
                                    {initials(resetTarget.full_name)}
                                </span>
                                <div className="min-w-0">
                                    <p className="font-extrabold text-ink">{resetTarget.full_name}</p>
                                    <p className="mt-0.5 font-mono text-sm text-slate-600">{resetTarget.nik}</p>
                                    <span
                                        className={`badge mt-2 ${
                                            resetTarget.is_password_set ? 'badge-completed' : 'badge-waiting'
                                        }`}
                                    >
                                        {resetTarget.is_password_set
                                            ? 'Portal aktif'
                                            : 'Menunggu aktivasi'}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div className="mt-4 flex items-start gap-2 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                            <AlertTriangleIcon size={18} className="mt-0.5 shrink-0" />
                            <p className="leading-relaxed">
                                Kata sandi lama akan dihapus. Pasien wajib melakukan aktivasi ulang
                                dengan NIK dan tanggal lahir sebelum dapat masuk ke portal.
                            </p>
                        </div>

                        <div className="mt-5 flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                className="btn-ghost"
                                onClick={() => setResetTarget(null)}
                                disabled={resetting}
                            >
                                Cari pasien lain
                            </button>
                            <button
                                type="button"
                                onClick={confirmReset}
                                disabled={resetting}
                                className="btn-primary min-h-[48px]"
                            >
                                {resetting ? (
                                    <span className="h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" />
                                ) : (
                                    <KeyIcon size={18} />
                                )}
                                Ya, Reset Password
                            </button>
                        </div>
                    </div>
                ) : (
                    <div>
                        <Field
                            label="Cari pasien"
                            htmlFor="reset-query"
                            hint="Masukkan minimal dua karakter NIK atau nama pasien."
                        >
                            <div className="relative">
                                <SearchIcon
                                    size={18}
                                    className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                                />
                                <input
                                    id="reset-query"
                                    type="search"
                                    value={resetQuery}
                                    onChange={(event) => setResetQuery(event.target.value)}
                                    placeholder="NIK atau nama pasien"
                                    autoComplete="off"
                                    autoFocus
                                    className="field-input pl-11"
                                />
                            </div>
                        </Field>

                        <div className="mt-4 min-h-[9rem]" aria-live="polite">
                            {resetSearching ? (
                                <div className="flex min-h-[9rem] items-center justify-center gap-3 text-sm font-semibold text-slate-500">
                                    <span className="h-5 w-5 animate-spin rounded-full border-2 border-clinical border-r-transparent" />
                                    Mencari arsip pasien...
                                </div>
                            ) : resetQuery.trim().length < 2 ? (
                                <div className="flex min-h-[9rem] flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 px-5 text-center">
                                    <KeyIcon size={26} className="text-slate-400" />
                                    <p className="mt-2 text-sm font-bold text-ink">Mulai dengan mencari pasien</p>
                                    <p className="mt-1 max-w-xs text-xs leading-relaxed text-slate-500">
                                        Hanya pasien dengan akun portal yang dapat direset aksesnya.
                                    </p>
                                </div>
                            ) : resetResults.length === 0 ? (
                                <div className="flex min-h-[9rem] flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 px-5 text-center">
                                    <SearchIcon size={24} className="text-slate-400" />
                                    <p className="mt-2 text-sm font-bold text-ink">Pasien tidak ditemukan</p>
                                    <p className="mt-1 text-xs text-slate-500">
                                        Periksa kembali ejaan nama atau 16 digit NIK.
                                    </p>
                                </div>
                            ) : (
                                <ul className="space-y-2">
                                    {resetResults.map((patient) => (
                                        <li key={patient.patient_id}>
                                            <button
                                                type="button"
                                                onClick={() => setResetTarget(patient)}
                                                disabled={!patient.has_portal_account}
                                                className="flex w-full items-center gap-3 rounded-2xl border border-line bg-white px-3 py-3 text-left transition hover:border-clinical/40 hover:bg-clinical-soft/40 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:opacity-70"
                                            >
                                                <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-hygiene-soft text-xs font-extrabold text-hygiene-dark">
                                                    {initials(patient.full_name)}
                                                </span>
                                                <span className="min-w-0 flex-1">
                                                    <span className="block truncate text-sm font-bold text-ink">
                                                        {patient.full_name}
                                                    </span>
                                                    <span className="mt-0.5 block font-mono text-xs text-slate-500">
                                                        {patient.nik}
                                                    </span>
                                                </span>
                                                <span
                                                    className={`badge shrink-0 ${
                                                        !patient.has_portal_account
                                                            ? 'badge-cancelled'
                                                            : patient.is_password_set
                                                              ? 'badge-completed'
                                                              : 'badge-waiting'
                                                    }`}
                                                >
                                                    {!patient.has_portal_account
                                                        ? 'Tanpa akun'
                                                        : patient.is_password_set
                                                          ? 'Portal aktif'
                                                          : 'Belum aktivasi'}
                                                </span>
                                                <KeyIcon
                                                    size={17}
                                                    className={patient.has_portal_account ? 'shrink-0 text-clinical' : 'shrink-0 text-slate-300'}
                                                />
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>

                        <div className="mt-5 flex justify-end border-t border-line pt-4">
                            <button type="button" className="btn-ghost" onClick={closeReset}>
                                Batal
                            </button>
                        </div>
                    </div>
                )}
            </Modal>
        </AdminLayout>
    );
}
