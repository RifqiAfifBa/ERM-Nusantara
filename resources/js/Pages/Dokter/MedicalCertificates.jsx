import { useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import DoctorLayout from '../../Components/DoctorLayout';
import EmptyState from '../../Components/EmptyState';
import Field from '../../Components/Field';
import {
    AlertTriangleIcon,
    CalendarIcon,
    CheckCircleIcon,
    ClipboardCheckIcon,
    FileTextIcon,
    PlusIcon,
    ShieldCheckIcon,
    StethoscopeIcon,
} from '../../Components/Icons';
import Modal from '../../Components/Modal';
import PageHeader from '../../Components/PageHeader';
import Pagination from '../../Components/Pagination';
import SearchSelect from '../../Components/SearchSelect';
import SectionCard from '../../Components/SectionCard';
import StatCard from '../../Components/StatCard';
import { formatDate, formatDateTime, formatNumber } from '../../lib/format';

function typeBadgeClass(type) {
    if (type === 'SICK_LEAVE') {
        return 'bg-amber-50 text-amber-800 ring-amber-200';
    }

    if (type === 'HEALTH') {
        return 'bg-emerald-50 text-emerald-800 ring-emerald-200';
    }

    return 'bg-clinical-soft text-clinical ring-clinical/20';
}

function calculateDays(startDate, endDate) {
    if (!startDate || !endDate) {
        return 0;
    }

    const start = new Date(`${startDate}T00:00:00`);
    const end = new Date(`${endDate}T00:00:00`);

    if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end < start) {
        return 0;
    }

    return Math.round((end.getTime() - start.getTime()) / 86400000) + 1;
}

function todayIso() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

export default function MedicalCertificates({
    certificates,
    availableRecords = [],
    selectedRecordId = null,
    typeOptions = [],
    stats = {},
    doctor,
}) {
    const [modalOpen, setModalOpen] = useState(Boolean(selectedRecordId));
    const [editing, setEditing] = useState(null);

    const form = useForm({
        record_id: selectedRecordId ? String(selectedRecordId) : '',
        type: 'SICK_LEAVE',
        start_date: todayIso(),
        end_date: todayIso(),
        purpose: '',
        notes: '',
    });

    const recordOptions = useMemo(
        () =>
            availableRecords.map((record) => ({
                value: String(record.record_id),
                label: `${record.patient_name} (${record.patient_no_rm})`,
                meta: `RM ${String(record.record_id).padStart(6, '0')} · ${formatDate(record.visit_date, 'short')} · ${record.icd10_code}`,
            })),
        [availableRecords],
    );

    const restDays = useMemo(
        () => calculateDays(form.data.start_date, form.data.end_date),
        [form.data.start_date, form.data.end_date],
    );

    useEffect(() => {
        if (selectedRecordId) {
            setEditing(null);
            form.setData({
                record_id: String(selectedRecordId),
                type: 'SICK_LEAVE',
                start_date: todayIso(),
                end_date: todayIso(),
                purpose: '',
                notes: '',
            });
            setModalOpen(true);
        }
    }, [selectedRecordId]);

    const openCreateModal = () => {
        setEditing(null);
        form.clearErrors();
        form.setData({
            record_id: selectedRecordId ? String(selectedRecordId) : '',
            type: 'SICK_LEAVE',
            start_date: todayIso(),
            end_date: todayIso(),
            purpose: '',
            notes: '',
        });
        setModalOpen(true);
    };

    const openEditModal = (certificate) => {
        setEditing(certificate);
        form.clearErrors();
        form.setData({
            record_id: String(certificate.record_id),
            type: certificate.type,
            start_date: certificate.start_date ?? todayIso(),
            end_date: certificate.end_date ?? todayIso(),
            purpose: certificate.purpose ?? '',
            notes: certificate.notes ?? '',
        });
        setModalOpen(true);
    };

    const closeModal = () => {
        if (form.processing) {
            return;
        }

        setModalOpen(false);
        setEditing(null);
        form.clearErrors();
    };

    const submit = (event) => {
        event.preventDefault();

        if (editing) {
            form.put(`/dokter/surat-medis/${editing.certificate_id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    setModalOpen(false);
                    setEditing(null);
                },
            });

            return;
        }

        form.post('/dokter/surat-medis', {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                form.reset();
            },
        });
    };

    const isSickLeave = form.data.type === 'SICK_LEAVE';
    const errorClass = (error) => (error ? 'border-red-400 focus:border-red-500 focus:ring-red-200' : '');

    return (
        <DoctorLayout title="Surat Keterangan Medis" active="certificates" fluid>
            <PageHeader
                eyebrow={`Ruang Dokter · ${doctor?.full_name ?? ''}`}
                title="Surat keterangan medis & surat sakit"
                description="Terbitkan surat sakit, surat sehat, atau surat keterangan medis resmi lengkap dengan tanda tangan elektronik dan QR verifikasi."
                actions={
                    <button
                        type="button"
                        onClick={openCreateModal}
                        disabled={availableRecords.length === 0}
                        className="btn-primary min-h-[48px] px-5 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <PlusIcon size={18} /> Terbitkan surat baru
                    </button>
                }
            />

            <section className="mt-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" aria-label="Ringkasan surat medis">
                <StatCard icon={FileTextIcon} label="Total surat" value={formatNumber(stats?.total)} hint="Seluruh penerbitan" tone="clinical" />
                <StatCard icon={CalendarIcon} label="Surat sakit" value={formatNumber(stats?.sickLeave)} hint="Izin istirahat" tone="amber" />
                <StatCard icon={ClipboardCheckIcon} label="Surat sehat / medis" value={formatNumber((stats?.health ?? 0) + (stats?.medical ?? 0))} hint="Administrasi & klinis" tone="green" />
                <StatCard icon={CheckCircleIcon} label="Bulan ini" value={formatNumber(stats?.thisMonth)} hint="Sudah bertanda tangan" tone="teal" />
            </section>

            <section className="mt-6">
                <SectionCard
                    title="Daftar surat yang telah diterbitkan"
                    description={`${certificates?.total ?? 0} dokumen elektronik tersedia untuk dicetak dan diunduh pasien`}
                    icon={FileTextIcon}
                    bodyClassName="pt-4"
                >
                    {certificates?.data?.length === 0 ? (
                        <EmptyState
                            icon={FileTextIcon}
                            title="Belum ada surat keterangan medis"
                            description={
                                availableRecords.length === 0
                                    ? 'Simpan minimal satu rekam medis terlebih dahulu untuk dapat menerbitkan surat sakit atau surat keterangan medis.'
                                    : 'Klik tombol "Terbitkan surat baru" untuk membuat Surat Sakit, Surat Sehat, atau Surat Keterangan Medis.'
                            }
                            action={
                                availableRecords.length > 0 ? (
                                    <button type="button" onClick={openCreateModal} className="btn-primary">
                                        <PlusIcon size={17} /> Terbitkan surat pertama
                                    </button>
                                ) : null
                            }
                        />
                    ) : (
                        <>
                            <div className="space-y-3">
                                {certificates.data.map((certificate) => (
                                    <article
                                        key={certificate.certificate_id}
                                        className="rounded-2xl border border-line bg-white p-4 transition hover:border-clinical/25"
                                    >
                                        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                            <div className="flex min-w-0 items-start gap-3.5">
                                                <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-clinical-soft text-clinical">
                                                    <StethoscopeIcon size={21} />
                                                </span>
                                                <div className="min-w-0">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className={`rounded-full px-2.5 py-0.5 text-[0.7rem] font-extrabold ring-1 ring-inset ${typeBadgeClass(certificate.type)}`}>
                                                            {certificate.type_label}
                                                        </span>
                                                        <span className="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-[0.7rem] font-bold text-slate-600">
                                                            {certificate.certificate_number}
                                                        </span>
                                                    </div>
                                                    <h3 className="mt-1.5 text-base font-extrabold leading-snug text-ink">
                                                        {certificate.patient?.full_name ?? '-'}
                                                    </h3>
                                                    <p className="mt-0.5 text-xs text-slate-500">
                                                        {certificate.patient?.no_rm ?? 'RM -'} · {certificate.polyclinic_name} · Terbit {formatDateTime(certificate.issued_at)}
                                                    </p>

                                                    {certificate.type === 'SICK_LEAVE' && certificate.start_date ? (
                                                        <p className="mt-2 inline-flex items-center gap-1.5 rounded-xl bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-900 ring-1 ring-inset ring-amber-200">
                                                            <CalendarIcon size={14} />
                                                            Istirahat {certificate.rest_days} hari ({formatDate(certificate.start_date, 'short')} – {formatDate(certificate.end_date, 'short')})
                                                        </p>
                                                    ) : null}

                                                    {certificate.purpose ? (
                                                        <p className="mt-2 text-xs text-slate-600">
                                                            <span className="font-bold text-slate-700">Keperluan:</span> {certificate.purpose}
                                                        </p>
                                                    ) : null}
                                                </div>
                                            </div>

                                            <div className="flex shrink-0 flex-wrap gap-2 sm:flex-col">
                                                <a
                                                    href={certificate.pdf_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl bg-clinical px-3.5 text-xs font-bold text-white transition hover:bg-clinical-dark"
                                                >
                                                    <FileTextIcon size={15} /> Pratinjau PDF
                                                </a>
                                                <button
                                                    type="button"
                                                    onClick={() => openEditModal(certificate)}
                                                    className="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-bold text-slate-600 transition hover:border-clinical/30 hover:text-clinical"
                                                >
                                                    Edit surat
                                                </button>
                                            </div>
                                        </div>
                                    </article>
                                ))}
                            </div>

                            <Pagination paginator={certificates} className="mt-5" />
                        </>
                    )}
                </SectionCard>
            </section>

            <div className="mt-5 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 text-xs leading-relaxed text-emerald-950">
                <ShieldCheckIcon size={18} className="mt-0.5 shrink-0 text-success" />
                <p>
                    Setiap surat yang diterbitkan langsung tersedia untuk diunduh pasien pada menu <strong>Surat Sakit</strong> di
                    portal pasien dan dilindungi kode QR verifikasi resmi.
                </p>
            </div>

            <Modal
                open={modalOpen}
                onClose={closeModal}
                title={editing ? `Edit ${editing.certificate_number}` : 'Terbitkan Surat Keterangan Medis'}
                description="Pilih kunjungan pasien dan jenis surat yang akan ditandatangani elektronik atas nama Anda."
                size="lg"
            >
                <form onSubmit={submit} className="space-y-4" noValidate>
                    {!editing ? (
                        <Field
                            label="Rekam medis pasien"
                            htmlFor="record_id"
                            required
                            error={form.errors.record_id}
                            hint="Pilih kunjungan yang pernah Anda tangani."
                        >
                            <SearchSelect
                                id="record_id"
                                options={recordOptions}
                                value={form.data.record_id}
                                onChange={(value) => form.setData('record_id', value)}
                                placeholder="Cari nama pasien, No. RM, atau kode diagnosis"
                                emptyMessage="Rekam medis tidak ditemukan."
                                error={Boolean(form.errors.record_id)}
                            />
                        </Field>
                    ) : (
                        <div className="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                            Pasien: <strong className="text-ink">{editing.patient?.full_name}</strong> ({editing.patient?.no_rm}) · RM {String(editing.record_id).padStart(6, '0')}
                        </div>
                    )}

                    <Field label="Jenis surat" htmlFor="type" required error={form.errors.type}>
                        <select
                            id="type"
                            value={form.data.type}
                            onChange={(event) => form.setData('type', event.target.value)}
                            className={`field-input ${errorClass(form.errors.type)}`}
                        >
                            {typeOptions.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </Field>

                    {isSickLeave ? (
                        <div className="rounded-2xl border border-amber-200 bg-amber-50/50 p-4">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Tanggal mulai istirahat" htmlFor="start_date" required error={form.errors.start_date}>
                                    <input
                                        id="start_date"
                                        type="date"
                                        value={form.data.start_date}
                                        onChange={(event) => form.setData('start_date', event.target.value)}
                                        className={`field-input bg-white ${errorClass(form.errors.start_date)}`}
                                    />
                                </Field>
                                <Field label="Tanggal selesai istirahat" htmlFor="end_date" required error={form.errors.end_date}>
                                    <input
                                        id="end_date"
                                        type="date"
                                        min={form.data.start_date || undefined}
                                        value={form.data.end_date}
                                        onChange={(event) => form.setData('end_date', event.target.value)}
                                        className={`field-input bg-white ${errorClass(form.errors.end_date)}`}
                                    />
                                </Field>
                            </div>
                            <p className="mt-2.5 text-xs font-bold text-amber-900">
                                {restDays > 0
                                    ? `Total lama istirahat: ${restDays} hari kalender (termasuk tanggal mulai dan selesai).`
                                    : 'Pilih rentang tanggal istirahat yang valid (maksimal 30 hari).'}
                            </p>
                        </div>
                    ) : null}

                    <Field
                        label="Keperluan surat"
                        htmlFor="purpose"
                        error={form.errors.purpose}
                        hint="Opsional. Contoh: Izin tidak masuk kerja, sekolah, atau administrasi instansi."
                    >
                        <input
                            id="purpose"
                            type="text"
                            maxLength={200}
                            value={form.data.purpose}
                            onChange={(event) => form.setData('purpose', event.target.value)}
                            placeholder="Contoh: Keperluan izin tidak masuk kerja"
                            className={`field-input ${errorClass(form.errors.purpose)}`}
                        />
                    </Field>

                    <Field
                        label="Keterangan medis tambahan"
                        htmlFor="notes"
                        error={form.errors.notes}
                        hint="Opsional. Disimpan terenkripsi dan ditampilkan pada surat PDF."
                    >
                        <textarea
                            id="notes"
                            rows={3}
                            maxLength={1000}
                            value={form.data.notes}
                            onChange={(event) => form.setData('notes', event.target.value)}
                            placeholder="Contoh: Pasien disarankan istirahat cukup dan kontrol kembali bila demam berlanjut."
                            className={`field-textarea ${errorClass(form.errors.notes)}`}
                        />
                    </Field>

                    {form.hasErrors ? (
                        <div className="flex items-start gap-2 rounded-2xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-900" role="alert">
                            <AlertTriangleIcon size={16} className="mt-0.5 shrink-0" />
                            <span>Periksa kembali kolom yang ditandai merah.</span>
                        </div>
                    ) : null}

                    <div className="flex flex-col-reverse gap-2 border-t border-line pt-4 sm:flex-row sm:justify-end">
                        <button type="button" onClick={closeModal} className="btn-ghost min-h-[46px] text-sm">
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="btn-primary min-h-[46px] px-5 text-sm disabled:opacity-60"
                        >
                            <CheckCircleIcon size={17} />
                            {editing ? 'Simpan perubahan' : 'Terbitkan surat'}
                        </button>
                    </div>
                </form>
            </Modal>
        </DoctorLayout>
    );
}
