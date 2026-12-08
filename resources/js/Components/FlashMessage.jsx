import { AnimatePresence, motion } from 'framer-motion';
import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { AlertTriangleIcon, CheckCircleIcon, CloseIcon } from './Icons';

export default function FlashMessage({ className = '' }) {
    const { flash } = usePage().props;
    const [message, setMessage] = useState(null);

    useEffect(() => {
        if (flash?.error) {
            setMessage({ type: 'error', text: flash.error });
            return;
        }

        if (flash?.success) {
            setMessage({ type: 'success', text: flash.success });
            const timer = window.setTimeout(() => setMessage(null), 7000);
            return () => window.clearTimeout(timer);
        }

        setMessage(null);
    }, [flash?.error, flash?.success]);

    const isError = message?.type === 'error';
    const Icon = isError ? AlertTriangleIcon : CheckCircleIcon;

    return (
        <AnimatePresence initial={false}>
            {message ? (
                <motion.div
                    initial={{ opacity: 0, y: -8 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: -8 }}
                    transition={{ duration: 0.2 }}
                    className={`flex items-start gap-3 rounded-2xl border px-4 py-3.5 text-sm font-semibold shadow-sm ${
                        isError
                            ? 'border-amber-300 bg-amber-50 text-amber-950'
                            : 'border-emerald-200 bg-emerald-50 text-emerald-950'
                    } ${className}`}
                    role={isError ? 'alert' : 'status'}
                >
                    <Icon size={21} className={`mt-0.5 shrink-0 ${isError ? 'text-warning' : 'text-success'}`} />
                    <p className="min-w-0 flex-1 leading-relaxed">{message.text}</p>
                    <button
                        type="button"
                        onClick={() => setMessage(null)}
                        className="-m-1 shrink-0 rounded-lg p-1 opacity-60 transition hover:bg-black/5 hover:opacity-100"
                        aria-label="Tutup pesan"
                    >
                        <CloseIcon size={16} />
                    </button>
                </motion.div>
            ) : null}
        </AnimatePresence>
    );
}
