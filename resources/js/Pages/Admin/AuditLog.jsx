import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AdminLayout from '../../Components/AdminLayout';
import EmptyState from '../../Components/EmptyState';
import Field from '../../Components/Field';
import {
    CalendarIcon,
    ClockIcon,
    RefreshIcon,
    SearchIcon,
    ShieldCheckIcon,
    UsersIcon,
} from '../../Components/Icons';
import PageHeader from '../../Components/PageHeader';
import Pagination from '../../Components/Pagination';
import SectionCard from '../../Components/SectionCard';
import StatCard from '../../Components/StatCard';
import { formatDateTime } from '../../lib/format';

const actionTones = {
    CREATE_RME: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    UPDATE_RME: 'bg-clinical-soft text-clinical ring-clinical/20',
    VIEW_RME: 'bg-slate-100 text-slate-700 ring-slate-200',
    RESET_PASSWORD: 'bg-amber-50 text-amber-800 ring-amber-200',
    ACTIVATE_ACCOUNT: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    UPDATE_PASSWORD: 'bg-amber-50 text-amber-800 ring-amber-200',
    UPDATE_PROFILE: 'bg-slate-100 text-slate-700 ring-slate-200',
    CREATE_APPOINTMENT: 'bg-clinical-soft text-clinical ring-clinical/20',
    CALL_QUEUE: 'bg-hygiene-soft text-hygiene-dark ring-hygiene/20',
    SKIP_QUEUE: 'bg-orange-50 text-orange-800 ring-orange-200',
    BREAK_GLASS: 'bg-red-50 text-red-800 ring-red-300',
    CREATE_REFERRAL: 'bg-violet-50 text-violet-700 ring-violet-200',
    ACTIVATE_STAFF: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    CANCEL_QUEUE: 'bg-red-50 text-red-700 ring-red-200',
    EXPORT_FHIR: 'bg-violet-50 text-violet-700 ring-violet-200',
    EXPORT_PDF: 'bg-violet-50 text-violet-700 ring-violet-200',
    DEACTIVATE_ACCOUNT: 'bg-red-50 text-red-700 ring-red-200',
    UPDATE_SETTINGS: 'bg-amber-50 text-amber-800 ring-amber-200',
};

function ActionBadge({ action }) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2.5 py-1 text-[0.7rem] font-extrabold ring-1 ring-inset ${
                actionTones[action.action_type] ?? 'bg-slate-100 text-slate-700 ring-slate-200'
            }`}
        >
            {action.action_label}
        </span>
    );
}

function ActorCell({ actor }) {
    if (typeof actor === 'string') {
        return <span className="text-sm font-semibold text-slate-500">{actor}</span>;
    }

    return (
        <div className="min-w-0">
            <p className="truncate text-sm font-bold text-ink">{actor.full_name}</p>
            <p className="mt-0.5 text-xs text-slate-500">
                {actor.role === 'ADMIN' ? 'Petugas' : actor.role === 'DOKTER' ? 'Dokter' : 'Pasien'}
                {actor.username ? ` · @${actor.username}` : ''}
            </p>
        </div>
    );
}

export default function AuditLog({ logs, filters, actions, summary }) {
    const [query, setQuery] = useState(filters?.q ?? '');
    const [action, setAction] = useState(filters?.action ?? '');
    const [dateFrom, setDateFrom] = useState(filters?.date_from ?? '');
    const [dateTo, setDateTo] = useState(filters?.date_to ?? '');

    useEffect(() => {
        setQuery(filters?.q ?? '');
        setAction(filters?.action ?? '');
        setDateFrom(filters?.date_from ?? '');
        setDateTo(filters?.date_to ?? '');
    }, [filters]);

    const applyFilters = (event) => {
        event.preventDefault();

        const params = {};

        if (query.trim() !== '') {
            params.q = query.trim();
        }

        if (action !== '') {
            params.action = action;
        }

        if (dateFrom !== '') {
            params.date_from = dateFrom;
        }

        if (dateTo !== '') {
            params.date_to = dateTo;
        }

        router.get('/admin/audit', params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const resetFilters = () => {
        setQuery('');
        setAction('');
        setDateFrom('');
        setDateTo('');

        router.get('/admin/audit', {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const hasFilters = Boolean(filters?.q || filters?.action || filters?.date_from || filters?.date_to);

    return (
        <AdminLayout title="Audit Trail" active="audit" fluid>
            <PageHeader
                eyebrow="Keamanan & Kepatuhan"
                title="Audit trail"
                description="Jejak akses dan perubahan data medis bersifat INSERT-only. Tidak ada baris audit yang dapat diubah atau dihapus."
                actions={
                    <button type="button" onClick={resetFilters} className="btn-secondary min-h-[48px] text-sm">
                        <RefreshIcon size={18} />
                        Bersihkan filter
                    </button>
                }
            />

            <section className="mt-6 grid grid-cols-3 gap-3" aria-label="Ringkasan audit">
                <StatCard icon={ShieldCheckIcon} label="Total catatan" value={summary?.total ?? 0} hint="Seluruh aktivitas" tone="clinical" />
                <StatCard icon={ClockIcon} label="Hari ini" value={summary?.today ?? 0} hint="Aktivitas tercatat" tone="amber" />
                <StatCard icon={UsersIcon} label="Aktor" value={summary?.actors ?? 0} hint="Akun unik" tone="teal" />
            </section>

            <div className="mt-5">
                <SectionCard
                    title="Filter aktivitas"
                    description="Persempit catatan berdasarkan kata kunci, jenis aksi, atau rentang tanggal."
                    icon={CalendarIcon}
                    bodyClassName="pt-4"
                >
                    <form onSubmit={applyFilters} className="grid gap-4 md:grid-cols-2 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,0.8fr)_minmax(0,0.8fr)_auto]">
                        <Field label="Pencarian" htmlFor="audit-query" hint="Nama aktor, target resource, atau alamat IP.">
                            <div className="relative">
                                <SearchIcon size={18} className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="audit-query"
                                    type="search"
                                    value={query}
                                    onChange={(event) => setQuery(event.target.value)}
                                    placeholder="Cari nama, target, atau IP..."
                                    className="field-input pl-11"
                                />
                            </div>
                        </Field>

                        <Field label="Jenis aksi" htmlFor="audit-action">
                            <select
                                id="audit-action"
                                value={action}
                                onChange={(event) => setAction(event.target.value)}
                                className="field-input"
                            >
                                <option value="">Semua aksi</option>
                                {(actions ?? []).map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </Field>

                        <Field label="Dari tanggal" htmlFor="audit-date-from">
                            <input
                                id="audit-date-from"
                                type="date"
                                value={dateFrom}
                                onChange={(event) => setDateFrom(event.target.value)}
                                max={dateTo || undefined}
                                className="field-input"
                            />
                        </Field>

                        <Field label="Sampai tanggal" htmlFor="audit-date-to">
                            <input
                                id="audit-date-to"
                                type="date"
                                value={dateTo}
                                onChange={(event) => setDateTo(event.target.value)}
                                min={dateFrom || undefined}
                                className="field-input"
                            />
                        </Field>

                        <div className="flex items-end">
                            <button type="submit" className="btn-primary w-full min-h-[52px] text-sm xl:w-auto">
                                <SearchIcon size={17} /> Terapkan
                            </button>
                        </div>
                    </form>
                </SectionCard>
            </div>

            <div className="mt-5">
                <SectionCard
                    title="Catatan aktivitas"
                    description={`${logs?.total ?? 0} baris audit ditemukan${hasFilters ? ' untuk filter aktif' : ''}.`}
                    icon={ShieldCheckIcon}
                    bodyClassName="pt-4"
                    action={
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800 ring-1 ring-inset ring-emerald-200">
                            <ShieldCheckIcon size={14} /> INSERT-only
                        </span>
                    }
                >
                    {logs?.data?.length === 0 ? (
                        <EmptyState
                            icon={ShieldCheckIcon}
                            title={hasFilters ? 'Tidak ada catatan yang cocok' : 'Belum ada aktivitas'}
                            description={
                                hasFilters
                                    ? 'Ubah kata kunci atau rentang tanggal untuk menemukan catatan audit.'
                                    : 'Aktivitas pengguna akan muncul di sini setelah sistem digunakan.'
                            }
                            action={
                                hasFilters ? (
                                    <button type="button" onClick={resetFilters} className="btn-secondary">
                                        Bersihkan filter
                                    </button>
                                ) : null
                            }
                        />
                    ) : (
                        <>
                            <div className="hidden overflow-x-auto lg:block">
                                <table className="data-table min-w-[880px]">
                                    <thead>
                                        <tr>
                                            <th>Waktu</th>
                                            <th>Aksi</th>
                                            <th>Aktor</th>
                                            <th>Target resource</th>
                                            <th>Alamat IP</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {logs.data.map((log) => (
                                            <tr key={log.log_id}>
                                                <td className="whitespace-nowrap font-semibold text-slate-600">
                                                    {formatDateTime(log.created_at)}
                                                </td>
                                                <td>
                                                    <ActionBadge action={log} />
                                                    {log.reason ? (
                                                        <p className="mt-1 max-w-[18rem] text-xs leading-relaxed text-slate-500">
                                                            {log.reason}
                                                        </p>
                                                    ) : null}
                                                </td>
                                                <td>
                                                    <ActorCell actor={log.actor} />
                                                </td>
                                                <td>
                                                    <span className="rounded-lg bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-600">
                                                        {log.target_resource}
                                                    </span>
                                                </td>
                                                <td className="font-mono text-xs text-slate-500">{log.ip_address ?? '-'}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <div className="space-y-3 lg:hidden">
                                {logs.data.map((log) => (
                                    <article key={log.log_id} className="rounded-2xl border border-line bg-white p-4">
                                        <div className="flex items-start justify-between gap-3">
                                            <ActionBadge action={log} />
                                            <span className="shrink-0 text-xs font-bold text-slate-500">
                                                {formatDateTime(log.created_at)}
                                            </span>
                                        </div>
                                        <div className="mt-3">
                                            <ActorCell actor={log.actor} />
                                        </div>
                                        {log.reason ? (
                                            <p className="mt-2 text-xs leading-relaxed text-slate-600">{log.reason}</p>
                                        ) : null}
                                        <div className="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                            <span className="rounded-lg bg-slate-100 px-2 py-1 font-mono font-semibold text-slate-600">
                                                {log.target_resource}
                                            </span>
                                            <span className="font-mono">IP {log.ip_address ?? '-'}</span>
                                        </div>
                                    </article>
                                ))}
                            </div>

                            <Pagination paginator={logs} className="mt-5" />
                        </>
                    )}
                </SectionCard>
            </div>

            <div className="mt-5 rounded-3xl border border-clinical/15 bg-clinical-soft/50 p-4">
                <div className="flex items-start gap-2.5 text-xs leading-relaxed text-slate-700">
                    <ShieldCheckIcon size={18} className="mt-0.5 shrink-0 text-clinical" />
                    <p>
                        Audit trail menyimpan aktor, jenis aksi, target resource, alamat IP, dan waktu kejadian. Trigger
                        basis data menolak operasi UPDATE maupun DELETE pada tabel ini.
                    </p>
                </div>
            </div>
        </AdminLayout>
    );
}
