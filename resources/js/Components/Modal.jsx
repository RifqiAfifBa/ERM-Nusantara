import { AnimatePresence, motion } from 'framer-motion';
import { useEffect, useId, useRef } from 'react';
import { CloseIcon } from './Icons';

const sizes = {
    sm: 'max-w-md',
    md: 'max-w-xl',
    lg: 'max-w-3xl',
    xl: 'max-w-5xl',
};

export default function Modal({
    open,
    onClose,
    title,
    description,
    children,
    size = 'lg',
    closeLabel = 'Tutup dialog',
}) {
    const panelRef = useRef(null);
    const onCloseRef = useRef(onClose);
    const titleId = useId();
    const descriptionId = useId();

    useEffect(() => {
        onCloseRef.current = onClose;
    }, [onClose]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const previousActive = document.activeElement;
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const focusTimer = window.setTimeout(() => panelRef.current?.focus(), 40);

        const handleKeyDown = (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                onCloseRef.current();
                return;
            }

            if (event.key !== 'Tab' || !panelRef.current) {
                return;
            }

            const focusable = panelRef.current.querySelectorAll(
                'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])',
            );

            if (focusable.length === 0) {
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        };

        document.addEventListener('keydown', handleKeyDown);

        return () => {
            window.clearTimeout(focusTimer);
            document.removeEventListener('keydown', handleKeyDown);
            document.body.style.overflow = previousOverflow;

            if (previousActive instanceof HTMLElement) {
                previousActive.focus();
            }
        };
    }, [open]);

    return (
        <AnimatePresence>
            {open ? (
                <motion.div
                    className="fixed inset-0 z-[80] flex items-end justify-center p-0 sm:items-center sm:p-6"
                    initial={{ opacity: 0 }}
                    animate={{ opacity: 1 }}
                    exit={{ opacity: 0 }}
                >
                    <button
                        type="button"
                        className="absolute inset-0 bg-ink/45 backdrop-blur-[3px]"
                        onClick={onClose}
                        aria-label={closeLabel}
                        tabIndex={-1}
                    />

                    <motion.div
                        ref={panelRef}
                        tabIndex={-1}
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby={titleId}
                        aria-describedby={description ? descriptionId : undefined}
                        initial={{ opacity: 0, y: 24, scale: 0.985 }}
                        animate={{ opacity: 1, y: 0, scale: 1 }}
                        exit={{ opacity: 0, y: 18, scale: 0.99 }}
                        transition={{ type: 'spring', stiffness: 260, damping: 26 }}
                        className={`relative max-h-[92vh] w-full overflow-y-auto rounded-t-[2rem] border border-white/70 bg-canvas shadow-2xl outline-none sm:rounded-[2rem] ${sizes[size] ?? sizes.lg}`}
                    >
                        <div className="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-line/80 bg-canvas/95 px-5 py-4 backdrop-blur-xl sm:px-7 sm:py-5">
                            <div className="min-w-0">
                                <h2 id={titleId} className="text-xl font-extrabold tracking-tight text-ink sm:text-2xl">
                                    {title}
                                </h2>
                                {description ? (
                                    <p id={descriptionId} className="mt-1 text-sm leading-relaxed text-slate-600">
                                        {description}
                                    </p>
                                ) : null}
                            </div>
                            <button
                                type="button"
                                onClick={onClose}
                                className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl border border-slate-200 bg-white text-slate-500 transition hover:border-slate-300 hover:text-ink"
                                aria-label="Tutup"
                            >
                                <CloseIcon size={20} />
                            </button>
                        </div>

                        <div className="px-5 py-5 sm:px-7 sm:py-6">{children}</div>
                    </motion.div>
                </motion.div>
            ) : null}
        </AnimatePresence>
    );
}
