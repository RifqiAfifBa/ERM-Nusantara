import { Head, Link, router, usePage } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { useState } from 'react';
import Brand from './Brand';
import FlashMessage from './FlashMessage';
import {
    CloseIcon,
    DashboardIcon,
    LogoutIcon,
    MenuIcon,
    SettingsIcon,
    ShieldCheckIcon,
    StethoscopeIcon,
    UsersIcon,
} from './Icons';

const navigation = [
    { key: 'dashboard', label: 'Dashboard', href: '/admin/dashboard', icon: DashboardIcon },
    { key: 'users', label: 'Pengguna', href: '/admin/pengguna', icon: UsersIcon },
    { key: 'audit', label: 'Audit Trail', href: '/admin/audit', icon: ShieldCheckIcon },
    { key: 'settings', label: 'Pengaturan', href: '/admin/pengaturan', icon: SettingsIcon },
];

function initials(name = '') {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

function NavigationLinks({ active, onNavigate }) {
    return (
        <nav aria-label="Navigasi petugas" className="space-y-1.5">
            {navigation.map((item) => {
                const Icon = item.icon;
                const isActive = item.key === active;

                return (
                    <Link
                        key={item.key}
                        href={item.href}
                        onClick={onNavigate}
                        aria-current={isActive ? 'page' : undefined}
                        className={`group flex min-h-[52px] items-center gap-3 rounded-2xl px-4 text-sm font-bold transition ${
                            isActive
                                ? 'bg-clinical text-white shadow-lg shadow-clinical/20'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-ink'
                        }`}
                    >
                        <Icon size={20} className={isActive ? 'text-white' : 'text-slate-400 group-hover:text-clinical'} />
                        {item.label}
                    </Link>
                );
            })}
        </nav>
    );
}

export default function AdminLayout({ title, active, children, fluid = false }) {
    const { auth, app } = usePage().props;
    const user = auth?.user;
    const [menuOpen, setMenuOpen] = useState(false);

    const logout = () => {
        router.post('/logout');
    };

    return (
        <div className="relative min-h-screen bg-canvas">
            <Head title={`${title} · Ruang Petugas`} />
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[90] focus:rounded-xl focus:bg-white focus:px-4 focus:py-3 focus:font-bold focus:shadow-lg"
            >
                Lewati ke konten utama
            </a>

            <div className="lg:grid lg:min-h-screen lg:grid-cols-[17.5rem_minmax(0,1fr)]">
                <aside className="sticky top-0 hidden h-screen flex-col border-r border-line bg-white/85 px-5 py-6 backdrop-blur-xl lg:flex">
                    <Link href="/admin/dashboard" aria-label="Dashboard RME-Nusantara">
                        <Brand />
                    </Link>

                    <div className="mt-7 flex items-center gap-2 rounded-2xl border border-hygiene/20 bg-hygiene-soft/70 px-3.5 py-3">
                        <StethoscopeIcon size={18} className="text-hygiene-dark" />
                        <div>
                            <p className="text-xs font-extrabold uppercase tracking-[0.14em] text-hygiene-dark">Ruang Petugas</p>
                            <p className="mt-0.5 text-xs text-slate-600">Operasional rawat jalan</p>
                        </div>
                    </div>

                    <div className="mt-7 flex-1">
                        <p className="mb-2 px-4 text-[0.65rem] font-extrabold uppercase tracking-[0.18em] text-slate-400">
                            Menu kerja
                        </p>
                        <NavigationLinks active={active} />
                    </div>

                    <div className="space-y-3">
                        <div className="rounded-2xl border border-slate-200 bg-slate-50/80 p-3.5">
                            <div className="flex items-center gap-2 text-xs font-bold text-slate-600">
                                <ShieldCheckIcon size={16} className="text-success" />
                                Perlindungan ePHI aktif
                            </div>
                            <p className="mt-1.5 text-[0.7rem] leading-relaxed text-slate-500">
                                Enkripsi AES-256 dan audit INSERT-only berjalan di setiap akses data.
                            </p>
                            <div className="mt-2.5 inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[0.65rem] font-bold text-emerald-800">
                                <span className="h-1.5 w-1.5 rounded-full bg-success" aria-hidden="true" />
                                SQLite terhubung
                            </div>
                        </div>

                        <div className="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3">
                            <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-clinical text-sm font-extrabold text-white">
                                {initials(user?.full_name)}
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-extrabold text-ink">{user?.full_name}</p>
                                <p className="truncate text-xs text-slate-500">
                                @{user?.username ?? 'admin'}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={logout}
                                className="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-slate-400 transition hover:bg-red-50 hover:text-red-700"
                                aria-label="Keluar dari ruang petugas"
                                title="Keluar"
                            >
                                <LogoutIcon size={19} />
                            </button>
                        </div>
                    </div>
                </aside>

                <div className="min-w-0">
                    <header className="sticky top-0 z-30 flex min-h-[68px] items-center justify-between gap-3 border-b border-line bg-canvas/90 px-4 backdrop-blur-xl lg:hidden">
                        <Link href="/admin/dashboard" aria-label="Dashboard RME-Nusantara">
                            <Brand compact />
                        </Link>
                        <div className="flex items-center gap-2">
                            <span className="hidden rounded-full bg-hygiene-soft px-3 py-1.5 text-xs font-bold text-hygiene-dark sm:inline-flex">
                                Ruang Petugas
                            </span>
                            <button
                                type="button"
                                onClick={() => setMenuOpen(true)}
                                className="grid h-11 w-11 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600"
                                aria-label="Buka menu petugas"
                            >
                                <MenuIcon size={21} />
                            </button>
                        </div>
                    </header>

                    <AnimatePresence>
                        {menuOpen ? (
                            <motion.div
                                className="fixed inset-0 z-[70] lg:hidden"
                                initial={{ opacity: 0 }}
                                animate={{ opacity: 1 }}
                                exit={{ opacity: 0 }}
                            >
                                <button
                                    type="button"
                                    className="absolute inset-0 bg-ink/45 backdrop-blur-sm"
                                    onClick={() => setMenuOpen(false)}
                                    aria-label="Tutup menu"
                                />
                                <motion.div
                                    initial={{ x: '100%' }}
                                    animate={{ x: 0 }}
                                    exit={{ x: '100%' }}
                                    transition={{ type: 'spring', stiffness: 280, damping: 30 }}
                                    className="absolute right-0 top-0 flex h-full w-[min(21rem,90vw)] flex-col bg-white p-5 shadow-2xl"
                                >
                                    <div className="flex items-center justify-between">
                                        <Brand compact />
                                        <button
                                            type="button"
                                            onClick={() => setMenuOpen(false)}
                                            className="grid h-11 w-11 place-items-center rounded-xl border border-slate-200 text-slate-500"
                                            aria-label="Tutup menu"
                                        >
                                            <CloseIcon size={20} />
                                        </button>
                                    </div>

                                    <div className="mt-7 flex-1">
                                        <NavigationLinks active={active} onNavigate={() => setMenuOpen(false)} />
                                    </div>

                                    <div className="rounded-2xl bg-slate-50 p-3">
                                        <p className="text-sm font-extrabold text-ink">{user?.full_name}</p>
                                        <p className="text-xs text-slate-500">@{user?.username ?? 'admin'}</p>
                                        <button
                                            type="button"
                                            onClick={logout}
                                            className="btn-ghost mt-2 w-full justify-start text-red-700 hover:bg-red-50"
                                        >
                                            <LogoutIcon size={18} /> Keluar
                                        </button>
                                    </div>
                                </motion.div>
                            </motion.div>
                        ) : null}
                    </AnimatePresence>

                    <main id="main-content" className="relative">
                        <div className="pointer-events-none absolute inset-x-0 top-0 h-72 bg-gradient-to-b from-clinical-soft/40 to-transparent" aria-hidden="true" />
                        <div className={`relative mx-auto w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8 ${fluid ? 'max-w-[96rem]' : 'max-w-7xl'}`}>
                            <FlashMessage className="mb-5" />
                            {children}
                            <footer className="mt-10 flex flex-col gap-1 border-t border-line pt-5 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                                <p>{app?.hospital?.name ?? 'RS Nusantara Sehat'} &middot; RME-Nusantara</p>
                                <p>Setiap akses rekam medis tercatat otomatis.</p>
                            </footer>
                        </div>
                    </main>
                </div>
            </div>
        </div>
    );
}
