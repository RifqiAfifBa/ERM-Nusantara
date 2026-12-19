import { Head, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import {
    BellIcon,
    CheckCircleIcon,
    ClockIcon,
    StethoscopeIcon,
} from '../../Components/Icons';
import { formatDate } from '../../lib/format';

function WaitingRow({ queue, index }) {
    return (
        <li className="flex items-center gap-4 border-b border-slate-100 py-4 last:border-0">
            <span className="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-clinical-soft text-lg font-extrabold text-clinical">
                {index + 1}
            </span>
            <div className="min-w-0 flex-1">
                <p className="text-2xl font-extrabold tracking-tight text-ink">{queue.queue_number}</p>
                <p className="truncate text-sm font-semibold text-slate-600">{queue.patient_name}</p>
            </div>
            <div className="hidden shrink-0 text-right sm:block">
                <p className="text-sm font-bold text-ink">{queue.polyclinic_name}</p>
                <p className="text-xs text-slate-500">{queue.doctor_name}</p>
            </div>
        </li>
    );
}

export default function QueueDisplay({
    facility,
    today,
    currentQueue,
    waitingQueues = [],
    stats = {},
    pollIntervalMs = 5000,
}) {
    const [audioEnabled, setAudioEnabled] = useState(false);
    const [audioSupported, setAudioSupported] = useState(true);
    const lastSpokenRef = useRef(null);

    useEffect(() => {
        if (typeof window === 'undefined') {
            return undefined;
        }

        const refresh = () => {
            router.reload({
                only: ['currentQueue', 'waitingQueues', 'stats'],
                preserveScroll: true,
                preserveState: true,
            });
        };

        if (window.Echo) {
            const channel = window.Echo.channel('public-queue-display');
            channel.listen('.queue.updated', refresh);

            return () => {
                channel.stopListening('.queue.updated', refresh);
                window.Echo.leave('public-queue-display');
            };
        }

        const timer = window.setInterval(refresh, pollIntervalMs);

        return () => window.clearInterval(timer);
    }, [pollIntervalMs]);

    useEffect(() => {
        if (typeof window === 'undefined' || !('speechSynthesis' in window)) {
            setAudioSupported(false);
        }
    }, []);

    useEffect(() => {
        if (typeof window === 'undefined' || !('speechSynthesis' in window)) {
            return;
        }

        if (!currentQueue) {
            lastSpokenRef.current = null;

            return;
        }

        if (!audioEnabled || currentQueue.appointment_id === lastSpokenRef.current) {
            return;
        }

        lastSpokenRef.current = currentQueue.appointment_id;

        const utterance = new SpeechSynthesisUtterance(
            `Nomor antrean ${currentQueue.queue_number}. ${currentQueue.patient_name}. Silakan menuju ${currentQueue.polyclinic_name}.`,
        );
        utterance.lang = 'id-ID';
        utterance.rate = 0.92;

        const indonesianVoice = window.speechSynthesis
            .getVoices()
            .find((voice) => voice.lang?.toLowerCase().startsWith('id'));

        if (indonesianVoice) {
            utterance.voice = indonesianVoice;
        }

        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(utterance);
    }, [audioEnabled, currentQueue]);

    const toggleAudio = () => {
        if (typeof window === 'undefined' || !('speechSynthesis' in window)) {
            setAudioSupported(false);

            return;
        }

        if (audioEnabled) {
            window.speechSynthesis.cancel();
            setAudioEnabled(false);
            lastSpokenRef.current = null;

            return;
        }

        window.speechSynthesis.getVoices();
        lastSpokenRef.current = null;
        setAudioEnabled(true);
    };

    return (
        <div className="relative min-h-screen overflow-hidden bg-ink text-white">
            <Head title="Layar Antrean" />
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_left,rgba(0,139,139,0.28),transparent_45%),radial-gradient(circle_at_bottom_right,rgba(0,90,156,0.38),transparent_50%)]" aria-hidden="true" />
            <div className="medical-grid pointer-events-none absolute inset-0 opacity-10" aria-hidden="true" />

            <main className="relative mx-auto flex min-h-screen w-full max-w-[110rem] flex-col px-5 py-6 sm:px-8 lg:px-12 lg:py-10">
                <header className="flex flex-col gap-4 border-b border-white/10 pb-6 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-center gap-3.5">
                        <span className="grid h-12 w-12 place-items-center rounded-2xl bg-white text-lg font-extrabold tracking-tight text-clinical shadow-lg shadow-clinical/10">
                            RN
                        </span>
                        <div>
                            <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.2em] text-white/50">
                                RME-Nusantara
                            </p>
                            <h1 className="text-xl font-extrabold tracking-tight sm:text-2xl">{facility}</h1>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <span className="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-4 py-2 text-xs font-bold text-white/75">
                            <ClockIcon size={15} />
                            {formatDate(today?.iso, 'full')}
                        </span>
                        <button
                            type="button"
                            onClick={toggleAudio}
                            disabled={!audioSupported}
                            className={`inline-flex min-h-[44px] items-center gap-2 rounded-full px-4 text-xs font-extrabold transition ${
                                audioEnabled
                                    ? 'bg-amber-300 text-amber-950 hover:bg-amber-200'
                                    : 'border border-white/15 bg-white/5 text-white/75 hover:bg-white/10'
                            } disabled:cursor-not-allowed disabled:opacity-40`}
                        >
                            <BellIcon size={16} />
                            {audioSupported
                                ? audioEnabled
                                    ? 'Suara aktif'
                                    : 'Aktifkan suara'
                                : 'Suara tidak tersedia'}
                        </button>
                    </div>
                </header>

                <div className="mt-6 grid flex-1 gap-6 lg:grid-cols-[1.15fr_0.85fr]">
                    <section className="relative flex min-h-[29rem] flex-col overflow-hidden rounded-[2.5rem] border border-white/10 bg-white/5 p-6 shadow-2xl shadow-black/20 sm:p-9">
                        <div className="absolute -right-16 -top-20 h-64 w-64 rounded-full bg-hygiene/20 blur-3xl" aria-hidden="true" />
                        <div className="relative flex items-start justify-between gap-4">
                            <div>
                                <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.2em] text-white/45">
                                    Panggilan saat ini
                                </p>
                                <p className="mt-1.5 text-sm text-white/60">
                                    Silakan menuju ruang periksa setelah nomor Anda dipanggil.
                                </p>
                            </div>
                            <span className={`inline-flex shrink-0 items-center gap-2 rounded-full px-3.5 py-2 text-xs font-bold ${currentQueue ? 'bg-amber-300/20 text-amber-100' : 'bg-white/10 text-white/55'}`}>
                                <span className={`h-2 w-2 rounded-full ${currentQueue ? 'animate-pulse bg-amber-300' : 'bg-white/40'}`} />
                                {currentQueue ? 'Dipanggil' : 'Menunggu'}
                            </span>
                        </div>

                        <div className="relative flex flex-1 flex-col items-center justify-center py-8 text-center" aria-live="assertive">
                            {currentQueue ? (
                                <>
                                    <p className="text-xs font-extrabold uppercase tracking-[0.24em] text-white/45">Nomor antrean</p>
                                    <p className="mt-2 text-[7rem] font-extrabold leading-none tracking-tighter text-white sm:text-[10rem] xl:text-[12rem]">
                                        {currentQueue.queue_number}
                                    </p>
                                    <p className="mt-4 max-w-full truncate text-2xl font-extrabold tracking-tight text-white sm:text-4xl">
                                        {currentQueue.patient_name}
                                    </p>
                                    <div className="mt-4 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-sm text-white/70 sm:text-base">
                                        <span className="inline-flex items-center gap-2">
                                            <StethoscopeIcon size={18} /> {currentQueue.polyclinic_name}
                                        </span>
                                        <span className="text-white/30">|</span>
                                        <span>{currentQueue.doctor_name}</span>
                                    </div>
                                </>
                            ) : (
                                <div className="max-w-lg">
                                    <span className="mx-auto grid h-20 w-20 place-items-center rounded-3xl bg-white/10 text-white/70">
                                        <CheckCircleIcon size={38} />
                                    </span>
                                    <p className="mt-5 text-3xl font-extrabold tracking-tight sm:text-4xl">
                                        Tidak ada panggilan aktif
                                    </p>
                                    <p className="mt-2 text-sm leading-relaxed text-white/55">
                                        Petugas akan memanggil antrean berikutnya. Mohon tetap berada di ruang tunggu.
                                    </p>
                                </div>
                            )}
                        </div>

                        <div className="relative flex flex-wrap items-center justify-between gap-3 border-t border-white/10 pt-5 text-xs text-white/45">
                            <span>
                                {audioSupported
                                    ? audioEnabled
                                        ? 'Panggilan suara aktif di layar ini.'
                                        : 'Aktifkan suara agar panggilan dibacakan.'
                                    : 'Browser ini tidak mendukung panggilan suara.'}
                            </span>
                            <span>Tersinkron realtime dengan ruang dokter</span>
                        </div>
                    </section>

                    <aside className="flex min-h-[29rem] flex-col rounded-[2.5rem] bg-canvas p-5 text-ink shadow-2xl shadow-black/20 sm:p-7">
                        <div className="flex items-start justify-between gap-4 border-b border-line pb-4">
                            <div>
                                <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.18em] text-clinical">
                                    Antrean menunggu
                                </p>
                                <h2 className="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">Berikutnya</h2>
                            </div>
                            <div className="text-right">
                                <p className="text-3xl font-extrabold tabular-nums text-clinical">{stats.waiting ?? 0}</p>
                                <p className="text-[0.65rem] font-bold uppercase tracking-[0.12em] text-slate-400">Antrean</p>
                            </div>
                        </div>

                        {waitingQueues.length === 0 ? (
                            <div className="flex flex-1 flex-col items-center justify-center py-10 text-center">
                                <span className="grid h-14 w-14 place-items-center rounded-2xl bg-white text-slate-400 shadow-sm">
                                    <ClockIcon size={26} />
                                </span>
                                <p className="mt-4 text-sm font-extrabold text-slate-600">Belum ada antrean menunggu</p>
                                <p className="mt-1 max-w-xs text-xs leading-relaxed text-slate-500">
                                    Nomor berikutnya akan tampil setelah petugas mendaftarkan pasien.
                                </p>
                            </div>
                        ) : (
                            <ol className="mt-2 flex-1 overflow-y-auto pr-1">
                                {waitingQueues.map((queue, index) => (
                                    <WaitingRow key={queue.appointment_id} queue={queue} index={index} />
                                ))}
                            </ol>
                        )}

                        <div className="mt-4 grid grid-cols-2 gap-2 border-t border-line pt-4">
                            <div className="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-100">
                                <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">
                                    Antrean menunggu
                                </p>
                                <p className="mt-1 text-xl font-extrabold tabular-nums text-ink">{stats.waiting ?? 0}</p>
                            </div>
                            <div className="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-100">
                                <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">
                                    Selesai hari ini
                                </p>
                                <p className="mt-1 text-xl font-extrabold tabular-nums text-success">{stats.completed ?? 0}</p>
                            </div>
                        </div>
                    </aside>
                </div>

                <footer className="mt-6 flex flex-col gap-2 border-t border-white/10 pt-4 text-[0.7rem] text-white/35 sm:flex-row sm:items-center sm:justify-between">
                    <p>Layar antrean publik RME-Nusantara. Hanya menampilkan antrean hari ini.</p>
                    <p>Jaga barang bawaan dan ikuti arahan petugas.</p>
                </footer>
            </main>
        </div>
    );
}
