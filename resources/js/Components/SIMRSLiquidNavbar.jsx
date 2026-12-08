import { Link } from '@inertiajs/react';
import { motion } from 'framer-motion';

export default function SIMRSLiquidNavbar({ items, active, variant = 'desktop', className = '' }) {
    const isMobile = variant === 'mobile';

    return (
        <nav
            aria-label={isMobile ? 'Navigasi utama pasien' : 'Navigasi portal pasien'}
            className={className}
        >
            <ul className={`flex items-center ${isMobile ? 'justify-between gap-0.5' : 'gap-1'}`}>
                {items.map((item) => {
                    const Icon = item.icon;
                    const isActive = item.key === active;

                    return (
                        <li key={item.key} className={isMobile ? 'flex-1' : ''}>
                            <Link
                                href={item.href}
                                aria-current={isActive ? 'page' : undefined}
                                className={`group relative flex flex-col items-center justify-center rounded-2xl font-bold transition ${
                                    isMobile ? 'min-h-[58px] gap-1 px-1 py-2 text-[0.65rem]' : 'min-h-[48px] flex-row gap-2 px-4 text-sm'
                                } ${isActive ? 'text-white' : 'text-slate-600 hover:text-ink'}`}
                            >
                                {isActive ? (
                                    <motion.span
                                        layoutId={`liquid-nav-${variant}`}
                                        className="absolute inset-0 rounded-2xl shadow-lg shadow-clinical/20"
                                        style={{
                                            background:
                                                'radial-gradient(circle at 20% 18%, rgba(0,139,139,0.95), rgba(0,90,156,0.98) 48%, #003b66 100%)',
                                        }}
                                        transition={{ type: 'spring', stiffness: 360, damping: 30 }}
                                        aria-hidden="true"
                                    />
                                ) : null}
                                <Icon size={isMobile ? 20 : 18} className="relative z-10 shrink-0" />
                                <span className="relative z-10 max-w-full truncate">{item.label}</span>
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}
