import { router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import AdminLayout from '../../Components/AdminLayout';
import EmptyState from '../../Components/EmptyState';
import {
    AlertTriangleIcon,
    CheckCircleIcon,
    KeyIcon,
    SearchIcon,
    ShieldCheckIcon,
    StethoscopeIcon,
    UserIcon,
    UsersIcon,
    XCircleIcon,
} from '../../Components/Icons';
import PageHeader from '../../Components/PageHeader';
import SectionCard from '../../Components/SectionCard';
import StatCard from '../../Components/StatCard';
import { initials } from '../../lib/format';

function roleLabel(role) {
    return role === 'DOKTER' ? 'Dokter' : 'Petugas';
}

export default function AdminUsers({ staff = [], patients = [], currentUserId, stats }) {
    const [activeTab, setActiveTab] = useState('staff');
    const [search, setSearch] = useState('');
    const [busyId, setBusyId] = useState(null);

    const filteredStaff = useMemo(() => {
        const term = search.trim().toLowerCase();

        if (!term) {
            return staff;
        }

        return staff.filter((user) =>
            [user.full_name, user.username, user.sip_number, user.str_number, roleLabel(user.role)]
                .filter(Boolean)
                .some((value) => String(value).toLowerCase().includes(term)),
        );
    }, [staff, search]);

    const filteredPatients = useMemo(() => {
        const term = search.trim().toLowerCase();

        if (!term) {
            return patients;
        }

        return patients.filter((user) =>
            [user.full_name, user.nik, user.no_rm, user.phone_number]
                .filter(Boolean)
                .some((value) => String(value).toLowerCase().includes(term)),
        );
    }, [patients, search]);

    const toggleStatus = (user) => {
        if (busyId !== null || user.user_id === currentUserId) {
            return;
        }

        const action = user.is_active ? 'nonaktifkan' : 'aktifkan kembali';

        if (!window.confirm(`${action[0].toUpperCase()}${action.slice(1)} akun ${user.full_name} (@${user.username})?`)) {
            return;
        }

        setBusyId(user.user_id);
        router.patch(
            `/admin/pengguna/${user.user_id}/status`,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => setBusyId(null),
            },
        );
    };

    return (
        <AdminLayout title="Manajemen Pengguna" active="users" fluid>
            <PageHeader
                eyebrow="Manajemen Akun"
                title="Pengguna & staf"
                description="Kelola status keaktifan akun staf dan pantau akun pasien portal. Admin tidak memiliki akses ke data klinis."
            />

            <section className="mt-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" aria-label="Ringkasan pengguna">
                <StatCard icon={UsersIcon} label="Total staf" value={stats?.totalStaff ?? 0} hint="Petugas & dokter" tone="clinical" />
                <StatCard icon={CheckCircleIcon} label="Staf aktif" value={stats?.activeStaff ?? 0} hint="Dapat masuk sistem" tone="green" />
                <StatCard icon={StethoscopeIcon} label="Dokter" value={stats?.doctors ?? 0} hint="Akun ruang dokter" tone="teal" />
                <StatCard icon={UserIcon} label="Pasien terdaftar" value={stats?.patients ?? 0} hint="Akun portal pasien" tone="amber" />
            </section>

            <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-sm" role="tablist" aria-label="Kategori pengguna">
                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'staff'}
                        onClick={() => {
                            setActiveTab('staff');
                            setSearch('');
                        }}
                        className={`inline-flex min-h-[44px] items-center gap-2 rounded-xl px-4 text-sm font-bold transition ${
                            activeTab === 'staff' ? 'bg-clinical text-white' : 'text-slate-600 hover:bg-slate-50'
                        }`}
                    >
                        <ShieldCheckIcon size={17} /> Staf &amp; dokter ({staff.length})
                    </button>
                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'patients'}
                        onClick={() => {
                            setActiveTab('patients');
                            setSearch('');
                        }}
                        className={`inline-flex min-h-[44px] items-center gap-2 rounded-xl px-4 text-sm font-bold transition ${
                            activeTab === 'patients' ? 'bg-clinical text-white' : 'text-slate-600 hover:bg-slate-50'
                        }`}
                    >
                        <UserIcon size={17} /> Pasien ({patients.length})
                    </button>
                </div>

                <div className="relative w-full sm:w-72">
                    <SearchIcon size={17} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                    <input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={activeTab === 'staff' ? 'Cari nama, username, SIP...' : 'Cari nama, NIK, No. RM...'}
                        className="field-input min-h-[44px] pl-10 text-sm"
                        aria-label="Cari pengguna"
                    />
                </div>
            </div>

            <div className="mt-4">
                {activeTab === 'staff' ? (
                    <SectionCard
                        title="Akun staf dan dokter"
                        description="Menonaktifkan akun akan menghentikan akses login tanpa menghapus jejak audit."
                        icon={UsersIcon}
                        bodyClassName="pt-4"
                    >
                        {filteredStaff.length === 0 ? (
                            <EmptyState
                                icon={SearchIcon}
                                title="Pengguna tidak ditemukan"
                                description={search ? `Tidak ada hasil untuk “${search}”.` : 'Belum ada akun staf.'}
                                action={
                                    search ? (
                                        <button type="button" onClick={() => setSearch('')} className="btn-secondary">
                                            Bersihkan pencarian
                                        </button>
                                    ) : null
                                }
                            />
                        ) : (
                            <>
                                <div className="hidden overflow-x-auto lg:block">
                                    <table className="data-table min-w-[860px]">
                                        <thead>
                                            <tr>
                                                <th>Staf</th>
                                                <th>Peran</th>
                                                <th>Nomor registrasi</th>
                                                <th>Status</th>
                                                <th className="text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {filteredStaff.map((user) => {
                                                const isSelf = user.user_id === currentUserId;
                                                const isBusy = busyId === user.user_id;

                                                return (
                                                    <tr key={user.user_id}>
                                                        <td>
                                                            <div className="flex items-center gap-3">
                                                                <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-clinical-soft text-xs font-extrabold text-clinical">
                                                                    {initials(user.full_name)}
                                                                </span>
                                                                <div className="min-w-0">
                                                                    <p className="truncate font-bold text-ink">
                                                                        {user.full_name}
                                                                        {isSelf ? (
                                                                            <span className="ml-2 rounded-full bg-hygiene-soft px-2 py-0.5 text-[0.65rem] font-bold text-hygiene-dark">
                                                                                Akun Anda
                                                                            </span>
                                                                        ) : null}
                                                                    </p>
                                                                    <p className="mt-0.5 text-xs text-slate-500">@{user.username}</p>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span
                                                                className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[0.7rem] font-extrabold ring-1 ring-inset ${
                                                                    user.role === 'DOKTER'
                                                                        ? 'bg-hygiene-soft text-hygiene-dark ring-hygiene/20'
                                                                        : 'bg-slate-100 text-slate-700 ring-slate-200'
                                                                }`}
                                                            >
                                                                {user.role === 'DOKTER' ? (
                                                                    <StethoscopeIcon size={13} />
                                                                ) : (
                                                                    <ShieldCheckIcon size={13} />
                                                                )}
                                                                {roleLabel(user.role)}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            {user.sip_number || user.str_number ? (
                                                                <div className="font-mono text-xs text-slate-600">
                                                                    {user.sip_number ? <p>SIP {user.sip_number}</p> : null}
                                                                    {user.str_number ? <p>STR {user.str_number}</p> : null}
                                                                </div>
                                                            ) : (
                                                                <span className="text-xs font-semibold text-slate-400">-</span>
                                                            )}
                                                        </td>
                                                        <td>
                                                            <span
                                                                className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[0.7rem] font-extrabold ring-1 ring-inset ${
                                                                    user.is_active
                                                                        ? 'bg-emerald-50 text-emerald-800 ring-emerald-200'
                                                                        : 'bg-red-50 text-red-700 ring-red-200'
                                                                }`}
                                                            >
                                                                <span
                                                                    className={`h-1.5 w-1.5 rounded-full ${
                                                                        user.is_active ? 'bg-emerald-500' : 'bg-red-500'
                                                                    }`}
                                                                />
                                                                {user.is_active ? 'Aktif' : 'Nonaktif'}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div className="flex justify-end">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => toggleStatus(user)}
                                                                    disabled={isSelf || isBusy || busyId !== null}
                                                                    title={
                                                                        isSelf
                                                                            ? 'Anda tidak dapat menonaktifkan akun sendiri'
                                                                            : undefined
                                                                    }
                                                                    className={`inline-flex min-h-[42px] items-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition disabled:cursor-not-allowed disabled:opacity-50 ${
                                                                        user.is_active
                                                                            ? 'border-slate-200 bg-white text-slate-600 hover:border-red-200 hover:bg-red-50 hover:text-red-700'
                                                                            : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100'
                                                                    }`}
                                                                >
                                                                    {isBusy ? (
                                                                        <span className="h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-r-transparent" />
                                                                    ) : user.is_active ? (
                                                                        <XCircleIcon size={15} />
                                                                    ) : (
                                                                        <CheckCircleIcon size={15} />
                                                                    )}
                                                                    {user.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                </div>

                                <div className="space-y-3 lg:hidden">
                                    {filteredStaff.map((user) => {
                                        const isSelf = user.user_id === currentUserId;
                                        const isBusy = busyId === user.user_id;

                                        return (
                                            <article key={user.user_id} className="rounded-2xl border border-line bg-white p-4">
                                                <div className="flex items-start justify-between gap-3">
                                                    <div className="flex min-w-0 items-center gap-3">
                                                        <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-clinical-soft text-xs font-extrabold text-clinical">
                                                            {initials(user.full_name)}
                                                        </span>
                                                        <div className="min-w-0">
                                                            <p className="truncate font-extrabold text-ink">{user.full_name}</p>
                                                            <p className="truncate text-xs text-slate-500">@{user.username}</p>
                                                        </div>
                                                    </div>
                                                    <span
                                                        className={`shrink-0 rounded-full px-2.5 py-1 text-[0.65rem] font-extrabold ${
                                                            user.is_active
                                                                ? 'bg-emerald-50 text-emerald-800'
                                                                : 'bg-red-50 text-red-700'
                                                        }`}
                                                    >
                                                        {user.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </span>
                                                </div>
                                                <div className="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                                    <span className="rounded-full bg-slate-100 px-2 py-0.5 font-bold text-slate-600">
                                                        {roleLabel(user.role)}
                                                    </span>
                                                    {user.sip_number ? <span className="font-mono">SIP {user.sip_number}</span> : null}
                                                    {user.str_number ? <span className="font-mono">STR {user.str_number}</span> : null}
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={() => toggleStatus(user)}
                                                    disabled={isSelf || isBusy || busyId !== null}
                                                    className={`mt-3 inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-xl border text-xs font-bold disabled:cursor-not-allowed disabled:opacity-50 ${
                                                        user.is_active
                                                            ? 'border-slate-200 bg-white text-slate-600'
                                                            : 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                                    }`}
                                                >
                                                    {user.is_active ? 'Nonaktifkan akun' : 'Aktifkan kembali'}
                                                </button>
                                            </article>
                                        );
                                    })}
                                </div>
                            </>
                        )}
                    </SectionCard>
                ) : (
                    <SectionCard
                        title="Akun portal pasien"
                        description="Daftar akun pasien aktif dan nonaktif. Reset kata sandi pasien tersedia di dashboard petugas."
                        icon={UserIcon}
                        bodyClassName="pt-4"
                    >
                        {filteredPatients.length === 0 ? (
                            <EmptyState
                                icon={SearchIcon}
                                title="Pasien tidak ditemukan"
                                description={search ? `Tidak ada hasil untuk “${search}”.` : 'Belum ada akun pasien.'}
                                action={
                                    search ? (
                                        <button type="button" onClick={() => setSearch('')} className="btn-secondary">
                                            Bersihkan pencarian
                                        </button>
                                    ) : null
                                }
                            />
                        ) : (
                            <>
                                <div className="hidden overflow-x-auto lg:block">
                                    <table className="data-table min-w-[760px]">
                                        <thead>
                                            <tr>
                                                <th>Pasien</th>
                                                <th>No. RM</th>
                                                <th>Kontak</th>
                                                <th>Status akun</th>
                                                <th>Password portal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {filteredPatients.map((patient) => (
                                                <tr key={patient.user_id}>
                                                    <td>
                                                        <div className="flex items-center gap-3">
                                                            <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-hygiene-soft text-xs font-extrabold text-hygiene-dark">
                                                                {initials(patient.full_name)}
                                                            </span>
                                                            <div className="min-w-0">
                                                                <p className="truncate font-bold text-ink">{patient.full_name}</p>
                                                                <p className="mt-0.5 font-mono text-xs text-slate-500">{patient.nik}</p>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td className="font-mono text-xs font-semibold text-slate-600">
                                                        {patient.no_rm ?? '-'}
                                                    </td>
                                                    <td className="text-xs text-slate-600">{patient.phone_number ?? '-'}</td>
                                                    <td>
                                                        <span
                                                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[0.7rem] font-extrabold ring-1 ring-inset ${
                                                                patient.is_active
                                                                    ? 'bg-emerald-50 text-emerald-800 ring-emerald-200'
                                                                    : 'bg-red-50 text-red-700 ring-red-200'
                                                            }`}
                                                        >
                                                            <span
                                                                className={`h-1.5 w-1.5 rounded-full ${
                                                                    patient.is_active ? 'bg-emerald-500' : 'bg-red-500'
                                                                }`}
                                                            />
                                                            {patient.is_active ? 'Aktif' : 'Nonaktif'}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span
                                                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[0.7rem] font-bold ${
                                                                patient.is_password_set
                                                                    ? 'bg-slate-100 text-slate-700'
                                                                    : 'bg-amber-50 text-amber-800'
                                                            }`}
                                                        >
                                                            <KeyIcon size={13} />
                                                            {patient.is_password_set ? 'Sudah diatur' : 'Belum diatur'}
                                                        </span>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                <div className="space-y-3 lg:hidden">
                                    {filteredPatients.map((patient) => (
                                        <article key={patient.user_id} className="rounded-2xl border border-line bg-white p-4">
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="min-w-0">
                                                    <p className="font-extrabold text-ink">{patient.full_name}</p>
                                                    <p className="mt-0.5 font-mono text-xs text-slate-500">{patient.nik}</p>
                                                </div>
                                                <span
                                                    className={`shrink-0 rounded-full px-2.5 py-1 text-[0.65rem] font-extrabold ${
                                                        patient.is_active
                                                            ? 'bg-emerald-50 text-emerald-800'
                                                            : 'bg-red-50 text-red-700'
                                                    }`}
                                                >
                                                    {patient.is_active ? 'Aktif' : 'Nonaktif'}
                                                </span>
                                            </div>
                                            <p className="mt-2 text-xs text-slate-500">
                                                {patient.no_rm ?? 'RM -'} · {patient.phone_number ?? 'Kontak -'}
                                            </p>
                                        </article>
                                    ))}
                                </div>
                            </>
                        )}
                    </SectionCard>
                )}
            </div>

            <div className="mt-5 rounded-3xl border border-amber-200/80 bg-amber-50/70 p-4">
                <div className="flex items-start gap-2.5 text-xs leading-relaxed text-amber-950">
                    <AlertTriangleIcon size={18} className="mt-0.5 shrink-0 text-amber-700" />
                    <p>
                        Perubahan status akun langsung berlaku dan tercatat di audit trail. Minimal harus ada satu
                        administrator aktif; akun Anda sendiri tidak dapat dinonaktifkan.
                    </p>
                </div>
            </div>
        </AdminLayout>
    );
}
