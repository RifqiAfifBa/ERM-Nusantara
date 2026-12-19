import { useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import DrawOutlineButton from './DrawOutlineButton';
import Field from './Field';
import { AlertTriangleIcon, ClockIcon, SearchIcon } from './Icons';
import Modal from './Modal';
import { formatDate, initials } from '../lib/format';

/**
 * Memasukkan pasien yang sudah terdaftar ke antrean hari ini tanpa mengisi ulang identitas.
 */
export default function QueueEntryModal({ open, onClose, polyclinics, queues }) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState([]);
    const [searching, setSearching] = useState(false);
    const [selected, setSelected] = useState(null);

    const firstPolyclinic = polyclinics?.[0];
    const form = useForm({
        patient_id: '',
        polyclinic_name: firstPolyclinic?.name ?? '',
        doctor_name: firstPolyclinic?.doctors?.[0] ?? '',
    });

    const selectedPolyclinic = polyclinics?.find((polyclinic) => polyclinic.name === form.data.polyclinic_name);

    const activeQueues = selected
        ? (queues ?? []).filter(
              (appointment) =>
                  appointment.patient?.patient_id === selected.patient_id &&
                  ['WAITING', 'IN_PROGRESS'].includes(appointment.status),
          )
        : [];

    useEffect(() => {
        if (open) {
            setQuery('');
            setResults([]);
            setSelected(null);
            form.reset();
            form.clearErrors();
        }
    }, [open]);

    useEffect(() => {
        const term = query.trim();

        if (!open || selected || term.length < 2) {
            setResults([]);
            setSearching(false);
            return undefined;
        }

        let active = true;
        const controller = new AbortController();
        setSearching(true);

        const timer = window.setTimeout(async () => {
            try {
                const response = await fetch(`/admin/pasien/cari?q=${encodeURIComponent(term)}`, {
                    signal: controller.signal,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error('Pencarian gagal');
                }

                const payload = await response.json();

                if (active) {
                    setResults(Array.isArray(payload.patients) ? payload.patients : []);
                }
            } catch (error) {
                if (active && error.name !== 'AbortError') {
                    setResults([]);
                }
            } finally {
                if (active) {
                    setSearching(false);
                }
            }
        }, 350);

        return () => {
            active = false;
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [open, query, selected]);

    const close = () => {
        if (form.processing) {
            return;
        }

        onClose();
    };

    const choosePatient = (patient) => {
        setSelected(patient);
        form.setData('patient_id', patient.patient_id);
        form.clearErrors('patient_id');
    };

    const changePatient = () => {
        setSelected(null);
        form.setData('patient_id', '');
    };

    const changePolyclinic = (name) => {
        const polyclinic = polyclinics?.find((item) => item.name === name);

        form.setData({
            ...form.data,
            polyclinic_name: name,
            doctor_name: polyclinic?.doctors?.[0] ?? '',
        });
    };

    const submit = (event) => {
        event.preventDefault();
        form.post('/admin/antrean', {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Modal
            open={open}
            onClose={close}
            title="Masukkan pasien ke antrean"
            description="Untuk pasien yang sudah terdaftar. Cari pasien, pilih poliklinik dan dokter, nomor antrean dibuat otomatis."
            size="md"
        >
            <form onSubmit={submit} className="space-y-5" noValidate>
                {selected ? (
                    <div className="rounded-2xl border border-clinical/15 bg-clinical-soft/60 p-4">
                        <div className="flex items-start gap-3">
                            <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-clinical text-sm font-extrabold text-white">
                                {initials(selected.full_name)}
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="font-extrabold text-ink">{selected.full_name}</p>
                                <p className="mt-0.5 font-mono text-xs text-slate-600">
                                    {selected.no_rm ?? 'RM -'} · NIK {selected.nik}
                                </p>
                                {selected.birth_date ? (
                                    <p className="mt-0.5 text-xs text-slate-500">
                                        Lahir {formatDate(selected.birth_date, 'short')}
                                    </p>
                                ) : null}
                                {selected.allergy_notes ? (
                                    <p className="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-amber-700">
                                        <AlertTriangleIcon size={12} /> Alergi: {selected.allergy_notes}
                                    </p>
                                ) : null}
                            </div>
                            <button
                                type="button"
                                onClick={changePatient}
                                disabled={form.processing}
                                className="shrink-0 text-xs font-bold text-clinical hover:underline"
                            >
                                Ganti
                            </button>
                        </div>

                        {activeQueues.length > 0 ? (
                            <p className="mt-3 flex items-start gap-1.5 rounded-xl bg-white/70 px-3 py-2 text-xs text-slate-600">
                                <ClockIcon size={14} className="mt-0.5 shrink-0 text-amber-600" />
                                Sudah ada antrean aktif hari ini:{' '}
                                {activeQueues
                                    .map((appointment) => `${appointment.queue_number} (${appointment.polyclinic_name})`)
                                    .join(', ')}
                            </p>
                        ) : null}
                    </div>
                ) : (
                    <div>
                        <Field
                            label="Cari pasien terdaftar"
                            htmlFor="queue-entry-query"
                            required
                            error={form.errors.patient_id}
                            hint="Minimal dua karakter: nama, NIK, atau nomor rekam medis."
                        >
                            <div className="relative">
                                <SearchIcon
                                    size={18}
                                    className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                                />
                                <input
                                    id="queue-entry-query"
                                    type="search"
                                    value={query}
                                    onChange={(event) => setQuery(event.target.value)}
                                    placeholder="Contoh: Siti atau 317101"
                                    autoComplete="off"
                                    autoFocus
                                    className="field-input pl-11"
                                />
                                {searching ? (
                                    <span
                                        className="absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin rounded-full border-2 border-clinical border-r-transparent"
                                        aria-label="Mencari pasien"
                                    />
                                ) : null}
                            </div>
                        </Field>

                        <div className="mt-3" aria-live="polite">
                            {query.trim().length >= 2 && !searching && results.length === 0 ? (
                                <p className="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-4 text-center text-sm text-slate-600">
                                    Pasien tidak ditemukan. Untuk pasien baru, gunakan <strong>Daftarkan pasien</strong>.
                                </p>
                            ) : null}
                            {results.length > 0 ? (
                                <ul className="space-y-2">
                                    {results.map((patient) => (
                                        <li key={patient.patient_id}>
                                            <button
                                                type="button"
                                                onClick={() => choosePatient(patient)}
                                                className="flex w-full items-center gap-3 rounded-2xl border border-line bg-white px-3 py-3 text-left transition hover:border-clinical/40 hover:bg-clinical-soft/40"
                                            >
                                                <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-hygiene-soft text-xs font-extrabold text-hygiene-dark">
                                                    {initials(patient.full_name)}
                                                </span>
                                                <span className="min-w-0 flex-1">
                                                    <span className="block truncate text-sm font-bold text-ink">
                                                        {patient.full_name}
                                                    </span>
                                                    <span className="mt-0.5 block font-mono text-xs text-slate-500">
                                                        {patient.no_rm ?? 'RM -'} · {patient.nik}
                                                    </span>
                                                </span>
                                                <span className="shrink-0 text-xs font-bold text-clinical">Pilih</span>
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            ) : null}
                        </div>
                    </div>
                )}

                {selected && form.errors.patient_id ? (
                    <p className="field-error" role="alert">
                        <AlertTriangleIcon size={16} className="shrink-0" />
                        {form.errors.patient_id}
                    </p>
                ) : null}

                <div className="grid gap-5 sm:grid-cols-2">
                    <Field
                        label="Poliklinik"
                        htmlFor="queue-entry-polyclinic"
                        required
                        error={form.errors.polyclinic_name}
                    >
                        <select
                            id="queue-entry-polyclinic"
                            value={form.data.polyclinic_name}
                            onChange={(event) => changePolyclinic(event.target.value)}
                            className={`field-input ${form.errors.polyclinic_name ? 'border-red-400' : ''}`}
                        >
                            {(polyclinics ?? []).map((polyclinic) => (
                                <option key={polyclinic.name} value={polyclinic.name}>
                                    {polyclinic.letter} · {polyclinic.name}
                                </option>
                            ))}
                        </select>
                    </Field>

                    <Field
                        label="Dokter tujuan"
                        htmlFor="queue-entry-doctor"
                        required
                        error={form.errors.doctor_name}
                    >
                        <select
                            id="queue-entry-doctor"
                            value={form.data.doctor_name}
                            onChange={(event) => form.setData('doctor_name', event.target.value)}
                            className={`field-input ${form.errors.doctor_name ? 'border-red-400' : ''}`}
                        >
                            {(selectedPolyclinic?.doctors ?? []).map((doctor) => (
                                <option key={doctor} value={doctor}>
                                    {doctor}
                                </option>
                            ))}
                        </select>
                    </Field>
                </div>

                <div className="flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:justify-end">
                    <button type="button" onClick={close} className="btn-ghost" disabled={form.processing}>
                        Batal
                    </button>
                    <DrawOutlineButton
                        type="submit"
                        loading={form.processing}
                        disabled={form.processing || !selected}
                        className="sm:min-w-[13rem]"
                    >
                        <ClockIcon size={19} />
                        Masukkan ke antrean
                    </DrawOutlineButton>
                </div>
            </form>
        </Modal>
    );
}
