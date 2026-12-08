import { motion, useReducedMotion } from 'framer-motion';
import { useEffect, useState } from 'react';

const messages = [
    'Menyiapkan ruang kerja klinis',
    'Menghubungkan rekam medis aman',
    'Memeriksa sesi dan perlindungan data',
];

export default function SIMRSLoadingScreen({ onComplete }) {
    const prefersReducedMotion = useReducedMotion();
    const [messageIndex, setMessageIndex] = useState(0);

    useEffect(() => {
        const duration = prefersReducedMotion ? 240 : 1750;
        const messageTimer = window.setInterval(() => {
            setMessageIndex((index) => Math.min(index + 1, messages.length - 1));
        }, prefersReducedMotion ? 100 : 540);

        const completionTimer = window.setTimeout(onComplete, duration);

        return () => {
            window.clearInterval(messageTimer);
            window.clearTimeout(completionTimer);
        };
    }, [onComplete, prefersReducedMotion]);

    return (
        <motion.div
            className="fixed inset-0 z-[100] grid place-items-center overflow-hidden bg-canvas px-6"
            initial={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            role="status"
            aria-live="polite"
            aria-label="Memuat RME-Nusantara"
        >
            <div className="medical-grid absolute inset-0 opacity-70" aria-hidden="true" />
            <div className="absolute left-1/2 top-1/3 h-72 w-72 -translate-x-1/2 rounded-full bg-hygiene/10 blur-3xl" aria-hidden="true" />
            <div className="absolute bottom-10 right-10 h-56 w-56 rounded-full bg-clinical/10 blur-3xl" aria-hidden="true" />

            <div className="relative flex w-full max-w-sm flex-col items-center text-center">
                <motion.div
                    className="relative grid h-24 w-24 place-items-center rounded-[2rem] border border-white bg-white shadow-dock"
                    initial={prefersReducedMotion ? false : { scale: 0.9, opacity: 0 }}
                    animate={{ scale: 1, opacity: 1 }}
                    transition={{ type: 'spring', stiffness: 180, damping: 18 }}
                >
                    <span className="absolute inset-0 rounded-[2rem] border border-hygiene/25 animate-pulse-ring" aria-hidden="true" />
                    <svg viewBox="0 0 48 48" className="h-12 w-12 text-clinical" fill="none" aria-hidden="true">
                        <path
                            d="M6 25h8l3.3-7.5 5.2 15 4-10h15.5"
                            stroke="currentColor"
                            strokeWidth="2.6"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        />
                        <path
                            d="M24 5v7M20.5 8.5h7"
                            stroke="#008B8B"
                            strokeWidth="2.2"
                            strokeLinecap="round"
                        />
                    </svg>
                </motion.div>

                <h1 className="mt-7 text-2xl font-extrabold tracking-tight text-ink">
                    RME<span className="text-hygiene">-</span>Nusantara
                </h1>
                <p className="mt-2 text-sm font-medium leading-relaxed text-slate-500">
                    Rekam medis yang tenang, aman, dan mudah dibaca.
                </p>

                <div className="mt-8 h-1.5 w-full overflow-hidden rounded-full bg-slate-200/80">
                    <motion.div
                        className="h-full rounded-full bg-gradient-to-r from-clinical via-clinical to-hygiene"
                        initial={{ width: '8%' }}
                        animate={{ width: '100%' }}
                        transition={{ duration: prefersReducedMotion ? 0.2 : 1.55, ease: 'easeInOut' }}
                    />
                </div>

                <p className="mt-4 min-h-5 text-sm font-semibold text-slate-600">
                    {messages[messageIndex]}
                    <span className="text-hygiene">...</span>
                </p>

                <div className="mt-8 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-4 py-2 text-xs font-bold text-slate-500">
                    <span className="h-2 w-2 rounded-full bg-success" aria-hidden="true" />
                    AES-256 &middot; Audit trail aktif
                </div>
            </div>
        </motion.div>
    );
}
