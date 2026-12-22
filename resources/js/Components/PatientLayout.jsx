import { Head, Link, usePage } from '@inertiajs/react';
import Brand from './Brand';
import FlashMessage from './FlashMessage';
import SIMRSLiquidNavbar from './SIMRSLiquidNavbar';
import TextScaleControl from './TextScaleControl';
import {
    ClipboardCheckIcon,
    FileTextIcon,
    HistoryIcon,
    HomeIcon,
    QrCodeIcon,
    UserIcon,
} from './Icons';

const navigation = [
    { key: 'dashboard', label: 'Beranda', href: '/pasien/dashboard', icon: HomeIcon },
    { key: 'history', label: 'Riwayat', href: '/pasien/riwayat', icon: HistoryIcon },
    { key: 'resume', label: 'Resume', href: '/pasien/pdf-preview', icon: FileTextIcon },
    { key: 'certificates', label: 'Surat Sakit', href: '/pasien/surat-sakit', icon: ClipboardCheckIcon },
    { key: 'qr', label: 'Paspor QR', href: '/pasien/paspor-qr', icon: QrCodeIcon },
    { key: 'profile', label: 'Profil', href: '/pasien/profil', icon: UserIcon },
];

function initials(name = '') {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

export default function PatientLayout({ title, active, children, wide = false }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const firstName = user?.full_name?.split(' ')[0] ?? 'Pasien';

    return (
        <div className="relative min-h-screen bg-canvas">
            <Head title={`${title} · Portal Pasien`} />
            <div className="pointer-events-none absolute inset-x-0 top-0 h-[28rem] bg-gradient-to-b from-hygiene-soft/60 via-canvas to-transparent" aria-hidden="true" />
            <div className="medical-grid pointer-events-none absolute inset-x-0 top-0 h-80 opacity-30" aria-hidden="true" />

            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[90] focus:rounded-xl focus:bg-white focus:px-4 focus:py-3 focus:font-bold focus:shadow-lg"
            >
                Lewati ke konten utama
            </a>

            <header className="relative z-30 px-3 pt-3 sm:px-5 lg:px-8 lg:pt-5">
                <div className={`mx-auto flex w-full items-center justify-between gap-3 rounded-[1.6rem] border border-white/80 bg-white/85 px-4 py-3 shadow-card backdrop-blur-2xl sm:px-5 ${wide ? 'max-w-[88rem]' : 'max-w-6xl'}`}>
                    <Link href="/pasien/dashboard" aria-label="Beranda portal pasien">
                        <Brand compact />
                    </Link>

                    <div className="hidden lg:block">
                        <SIMRSLiquidNavbar items={navigation} active={active} />
                    </div>

                    <div className="flex items-center gap-2">
                        <TextScaleControl compact className="hidden sm:inline-flex" />
                        <Link
                            href="/pasien/profil"
                            className="flex min-h-[44px] items-center gap-2 rounded-2xl border border-slate-200 bg-white py-1.5 pl-1.5 pr-3 transition hover:border-hygiene/40"
                            aria-label={`Profil ${user?.full_name ?? 'pasien'}`}
                        >
                            <span className="grid h-9 w-9 place-items-center rounded-xl bg-clinical text-xs font-extrabold text-white">
                                {initials(user?.full_name)}
                            </span>
                            <span className="hidden text-left sm:block">
                                <span className="block text-xs font-extrabold leading-tight text-ink">{firstName}</span>
                                <span className="block text-[0.65rem] text-slate-500">Pasien</span>
                            </span>
                        </Link>
                    </div>
                </div>
            </header>

            <main
                id="main-content"
                className={`relative z-10 mx-auto w-full px-4 pb-32 pt-6 sm:px-6 lg:px-8 lg:pb-12 lg:pt-8 ${wide ? 'max-w-[88rem]' : 'max-w-6xl'}`}
            >
                <FlashMessage className="mb-5" />
                {children}
                <footer className="mt-10 border-t border-line pt-5 text-center text-xs leading-relaxed text-slate-500">
                    Portal pasien RME-Nusantara &middot; Data medis Anda dilindungi enkripsi dan tercatat dalam audit trail.
                </footer>
            </main>

            <div className="fixed inset-x-3 bottom-3 z-40 lg:hidden">
                <div className="glass-dock safe-bottom mx-auto max-w-xl rounded-[1.7rem] p-2">
                    <SIMRSLiquidNavbar items={navigation} active={active} variant="mobile" />
                </div>
            </div>
        </div>
    );
}
