import { Head, Link } from '@inertiajs/react';
import Brand from './Brand';
import FlashMessage from './FlashMessage';
import TextScaleControl from './TextScaleControl';
import { ArrowLeftIcon, ArrowRightIcon, LockIcon, ShieldCheckIcon } from './Icons';

export default function GuestLayout({
    title,
    children,
    secondaryLink,
    backLink,
    showTextScale = false,
    maxWidth = 'max-w-6xl',
}) {
    return (
        <div className="relative min-h-screen overflow-hidden bg-canvas">
            <Head title={title} />

            <div className="soft-radial absolute inset-0" aria-hidden="true" />
            <div className="medical-grid absolute inset-0 opacity-40" aria-hidden="true" />
            <div className="absolute -left-24 top-24 h-80 w-80 rounded-full bg-hygiene/10 blur-3xl" aria-hidden="true" />
            <div className="absolute -right-24 bottom-10 h-80 w-80 rounded-full bg-clinical/10 blur-3xl" aria-hidden="true" />

            <a
                href="#konten-utama"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[90] focus:rounded-xl focus:bg-white focus:px-4 focus:py-3 focus:font-bold focus:shadow-lg"
            >
                Lewati ke konten utama
            </a>

            <div className="relative z-10 mx-auto flex min-h-screen w-full flex-col px-4 sm:px-6 lg:px-8">
                <header className={`mx-auto flex w-full ${maxWidth} flex-wrap items-center justify-between gap-3 py-5`}>
                    <Link href="/pasien/login" aria-label="RME-Nusantara, kembali ke portal pasien">
                        <Brand />
                    </Link>

                    <div className="flex items-center gap-2">
                        {showTextScale ? <TextScaleControl compact /> : null}
                        {backLink ? (
                            <Link
                                href={backLink.href}
                                className="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl px-3 text-sm font-bold text-slate-600 transition hover:bg-white/70 hover:text-clinical"
                            >
                                <ArrowLeftIcon size={15} />
                                {backLink.label}
                            </Link>
                        ) : null}
                        {secondaryLink ? (
                            <Link
                                href={secondaryLink.href}
                                className="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl px-3 text-sm font-bold text-slate-600 transition hover:bg-white/70 hover:text-clinical"
                            >
                                {secondaryLink.label}
                                <ArrowRightIcon size={15} />
                            </Link>
                        ) : null}
                    </div>
                </header>

                <main id="konten-utama" className={`mx-auto flex w-full ${maxWidth} flex-1 flex-col pb-8`}>
                    <FlashMessage className="mb-4" />
                    {children}
                </main>

                <footer className={`mx-auto flex w-full ${maxWidth} flex-col gap-2 border-t border-slate-200/80 py-5 text-xs font-medium text-slate-500 sm:flex-row sm:items-center sm:justify-between`}>
                    <p>
                        &copy; {new Date().getFullYear()} RS Nusantara Sehat &middot; RME-Nusantara v1.0.0
                    </p>
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
                        <span className="inline-flex items-center gap-1.5">
                            <LockIcon size={13} /> Data terenkripsi
                        </span>
                        <span className="inline-flex items-center gap-1.5">
                            <ShieldCheckIcon size={13} /> Audit trail aktif
                        </span>
                    </div>
                </footer>
            </div>
        </div>
    );
}
