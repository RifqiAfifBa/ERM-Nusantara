import { Link } from '@inertiajs/react';
import { ChevronLeftIcon, ChevronRightIcon } from './Icons';

function pageLabel(label) {
    return String(label)
        .replace(/&laquo;/g, '')
        .replace(/&raquo;/g, '')
        .replace(/&amp;/g, '&')
        .trim();
}

export default function Pagination({ paginator, className = '' }) {
    if (!paginator || paginator.last_page <= 1) {
        return null;
    }

    const pages = (paginator.links ?? []).slice(1, -1);

    return (
        <nav
            className={`flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between ${className}`}
            aria-label="Navigasi halaman"
        >
            <p className="text-sm font-medium text-slate-600">
                Menampilkan <span className="font-bold text-ink">{paginator.from ?? 0}</span>–
                <span className="font-bold text-ink">{paginator.to ?? 0}</span> dari{' '}
                <span className="font-bold text-ink">{paginator.total}</span> data
            </p>

            <div className="flex items-center gap-2">
                {paginator.prev_page_url ? (
                    <Link
                        href={paginator.prev_page_url}
                        preserveScroll
                        className="grid h-11 w-11 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-clinical/30 hover:text-clinical"
                        aria-label="Halaman sebelumnya"
                    >
                        <ChevronLeftIcon size={18} />
                    </Link>
                ) : (
                    <span className="grid h-11 w-11 place-items-center rounded-xl border border-slate-200 bg-slate-50 text-slate-300" aria-hidden="true">
                        <ChevronLeftIcon size={18} />
                    </span>
                )}

                <div className="hidden items-center gap-1 sm:flex">
                    {pages.map((link, index) =>
                        link.url ? (
                            <Link
                                key={`${link.label}-${index}`}
                                href={link.url}
                                preserveScroll
                                aria-current={link.active ? 'page' : undefined}
                                className={`grid h-11 min-w-[2.75rem] place-items-center rounded-xl px-2 text-sm font-bold transition ${
                                    link.active
                                        ? 'bg-clinical text-white'
                                        : 'border border-transparent text-slate-600 hover:border-slate-200 hover:bg-white hover:text-ink'
                                }`}
                            >
                                {pageLabel(link.label)}
                            </Link>
                        ) : (
                            <span key={`${link.label}-${index}`} className="grid h-11 min-w-[2.75rem] place-items-center text-sm text-slate-400">
                                {pageLabel(link.label)}
                            </span>
                        ),
                    )}
                </div>

                <span className="px-2 text-sm font-bold text-slate-600 sm:hidden">
                    {paginator.current_page} / {paginator.last_page}
                </span>

                {paginator.next_page_url ? (
                    <Link
                        href={paginator.next_page_url}
                        preserveScroll
                        className="grid h-11 w-11 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-clinical/30 hover:text-clinical"
                        aria-label="Halaman berikutnya"
                    >
                        <ChevronRightIcon size={18} />
                    </Link>
                ) : (
                    <span className="grid h-11 w-11 place-items-center rounded-xl border border-slate-200 bg-slate-50 text-slate-300" aria-hidden="true">
                        <ChevronRightIcon size={18} />
                    </span>
                )}
            </div>
        </nav>
    );
}
