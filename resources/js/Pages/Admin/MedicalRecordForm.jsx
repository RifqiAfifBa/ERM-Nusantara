import { Link, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import AdminLayout from '../../Components/AdminLayout';
import DrawOutlineButton from '../../Components/DrawOutlineButton';
import Field from '../../Components/Field';
import {
    ActivityIcon,
    AlertTriangleIcon,
    ArrowLeftIcon,
    BeakerIcon,
    CalendarIcon,
    CheckCircleIcon,
    ClipboardCheckIcon,
    CloseIcon,
    FileTextIcon,
    PillIcon,
    PlusIcon,
    SaveIcon,
    ShieldCheckIcon,
    StethoscopeIcon,
    ThermometerIcon,
} from '../../Components/Icons';
import PageHeader from '../../Components/PageHeader';
import SearchSelect from '../../Components/SearchSelect';
import SectionCard from '../../Components/SectionCard';
import StatusBadge from '../../Components/StatusBadge';
import { formatDate, formatDateTime, initials } from '../../lib/format';

const steps = [
    { key: 'S', label: 'Subjektif', icon: FileTextIcon },
    { key: 'O', label: 'Objektif', icon: ActivityIcon },
    { key: 'A', label: 'Asesmen', icon: ClipboardCheckIcon },
    { key: 'P', label: 'Plan', icon: PillIcon },
];

const auditLabels = {
    CREATE_RME: 'Rekam medis dibuat',
    UPDATE_RME: 'Rekam medis diperbarui',
    EXPORT_PDF: 'Resume PDF diakses',
    EXPORT_FHIR: 'Data FHIR diakses',
};

function ageFromBirthDate(value) {
    if (!value) {
        return null;
    }

    const birthDate = new Date(`${value}T00:00:00`);

    if (Number.isNaN(birthDate.getTime())) {
        return null;
    }

    const now = new Date();
    let age = now.getFullYear() - birthDate.getFullYear();
    const monthDiff = now.getMonth() - birthDate.getMonth();

    if (monthDiff < 0 || (monthDiff === 0 && now.getDate() < birthDate.getDate())) {
        age -= 1;
    }

    return age >= 0 ? age : null;
}

function initialPrescriptions(record) {
    return (record?.prescriptions ?? []).map((prescription) => ({
        medication_kfa_code: prescription.medication_kfa_code ?? '',
        dosage: prescription.dosage ?? '',
        instruction_schedule: prescription.instruction_schedule ?? '',
    }));
}

function errorClass(error) {
    return error ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '';
}

export default function MedicalRecordForm({
    mode,
    appointment,
    record,
    patientHistory = [],
    auditLogs = [],
    icd10Options = [],
    icd9Options = [],
    kfaOptions = [],
}) {
    const patient = appointment?.patient;
    const isEdit = mode === 'edit';
    const [activeStep, setActiveStep] = useState('S');
    const age = ageFromBirthDate(patient?.birth_date);
    const encounter = record?.encounter;

    const form = useForm({
        systolic_bp: encounter?.systolic_bp ?? '',
        diastolic_bp: encounter?.diastolic_bp ?? '',
        temperature: encounter?.temperature ?? '',
        pulse_rate: encounter?.pulse_rate ?? '',
        respiratory_rate: encounter?.respiratory_rate ?? '',
        subjective_notes: record?.subjective_notes ?? '',
        objective_notes: record?.objective_notes ?? '',
        icd10_code: record?.icd10_code ?? '',
        icd9_code: record?.icd9_code ?? '',
        supporting_exam_notes: record?.supporting_exam_notes ?? '',
        consent_given: record?.consent_given ?? false,
        consent_notes: record?.consent_notes ?? '',
        plan_notes: record?.plan_notes ?? '',
        prescriptions: initialPrescriptions(record),
    });

    const icd10SelectOptions = useMemo(
        () =>
            icd10Options.map((option) => ({
                value: option.code,
                label: `${option.code} · ${option.description}`,
                meta: 'Diagnosis ICD-10',
            })),
        [icd10Options],
    );

    const icd9SelectOptions = useMemo(
        () =>
            icd9Options.map((option) => ({
                value: option.code,
                label: `${option.code} · ${option.description}`,
                meta: 'Tindakan ICD-9-CM',
            })),
        [icd9Options],
    );

    const medicationOptions = useMemo(
        () =>
            kfaOptions.map((medication) => ({
                value: medication.code,
                label: medication.name,
                meta: `${medication.form} · ${medication.strength} · ${medication.category}`,
            })),
        [kfaOptions],
    );

    useEffect(() => {
        const handleShortcut = (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
                event.preventDefault();
                document.getElementById('rme-form')?.requestSubmit();
            }
        };

        window.addEventListener('keydown', handleShortcut);

        return () => window.removeEventListener('keydown', handleShortcut);
    }, []);

    const submit = (event) => {
        event.preventDefault();

        if (isEdit) {
            form.put(`/admin/rme/edit/${record.record_id}`, { preserveScroll: true });
            return;
        }

        form.post(`/admin/rme/${appointment.appointment_id}`, { preserveScroll: true });
    };

    const updatePrescription = (index, field, value) => {
        const next = form.data.prescriptions.map((prescription, prescriptionIndex) =>
            prescriptionIndex === index ? { ...prescription, [field]: value } : prescription,
        );

        form.setData('prescriptions', next);
    };

    const changeMedication = (index, code) => {
        const medication = kfaOptions.find((item) => String(item.code) === String(code));

        const next = form.data.prescriptions.map((prescription, prescriptionIndex) =>
            prescriptionIndex === index
                ? {
                      ...prescription,
                      medication_kfa_code: code,
                      dosage: medication?.default_dosage ?? prescription.dosage,
                      instruction_schedule:
                          medication?.default_instruction ?? prescription.instruction_schedule,
                  }
                : prescription,
        );

        form.setData('prescriptions', next);
    };

    const addPrescription = () => {
        const medication = kfaOptions[0];

        form.setData('prescriptions', [
            ...form.data.prescriptions,
            {
                medication_kfa_code: medication?.code ?? '',
                dosage: medication?.default_dosage ?? '',
                instruction_schedule: medication?.default_instruction ?? '',
            },
        ]);
    };

    const removePrescription = (index) => {
        form.setData(
            'prescriptions',
            form.data.prescriptions.filter((_, prescriptionIndex) => prescriptionIndex !== index),
        );
    };

    const prescriptionError = (index, field) => form.errors[`prescriptions.${index}.${field}`];

    return (
        <AdminLayout title={isEdit ? 'Edit Rekam Medis' : 'Rekam Medis Baru'} active="dashboard" fluid>
            <PageHeader
                eyebrow={isEdit ? `Pembaruan RME · No. ${String(record?.record_id).padStart(6, '0')}` : 'Pemeriksaan baru'}
                title="Formulir Rekam Medis"
                description="Lengkapi SOAP, tanda vital, diagnosis, tindakan, dan resep elektronik dalam satu alur."
                actions={
                    <>
                        <Link href="/admin/dashboard" className="btn-ghost min-h-[48px] text-sm">
                            <ArrowLeftIcon size={18} />
                            Antrean
                        </Link>
                        <DrawOutlineButton
                            type="submit"
                            form="rme-form"
                            loading={form.processing}
                            disabled={form.processing}
                            className="min-h-[48px] px-5 text-sm"
                        >
                            <SaveIcon size={18} />
                            {isEdit ? 'Simpan perubahan' : 'Simpan & enkripsi RME'}
                            <kbd className="ml-1 hidden rounded-md border border-white/25 bg-white/10 px-1.5 py-0.5 text-[0.65rem] font-semibold lg:inline">
                                Ctrl+S
                            </kbd>
                        </DrawOutlineButton>
                    </>
                }
            />

            <section className="mt-6 overflow-hidden rounded-3xl border border-white/80 bg-white shadow-card">
                <div className="flex flex-col gap-4 bg-gradient-to-r from-clinical-soft/90 via-white to-hygiene-soft/70 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex min-w-0 items-start gap-3.5">
                        <span className="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-clinical text-base font-extrabold text-white shadow-lg shadow-clinical/20">
                            {initials(patient?.full_name)}
                        </span>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h2 className="text-xl font-extrabold tracking-tight text-ink">
                                    {patient?.full_name}
                                </h2>
                                <StatusBadge status={appointment?.status} />
                            </div>
                            <p className="mt-1 font-mono text-xs font-semibold text-slate-600">
                                {patient?.nik}
                                {age !== null ? ` · ${age} tahun` : ''}
                                {patient?.birth_date ? ` · ${formatDate(patient.birth_date)}` : ''}
                            </p>
                            <p className="mt-1 text-xs text-slate-500">{patient?.phone_number ?? 'Nomor kontak belum tersedia'}</p>
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:min-w-[31rem]">
                        <div className="rounded-2xl border border-slate-200 bg-white px-3 py-2">
                            <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">Antrean</p>
                            <p className="mt-0.5 text-lg font-extrabold text-ink">{appointment?.queue_number}</p>
                        </div>
                        <div className="rounded-2xl border border-slate-200 bg-white px-3 py-2">
                            <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">Tanggal</p>
                            <p className="mt-1 text-sm font-bold text-ink">{formatDate(appointment?.visit_date, 'short')}</p>
                        </div>
                        <div className="col-span-2 rounded-2xl border border-slate-200 bg-white px-3 py-2">
                            <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.12em] text-slate-400">
                                Poliklinik &amp; dokter
                            </p>
                            <p className="mt-0.5 truncate text-sm font-bold text-ink">{appointment?.polyclinic_name}</p>
                            <p className="truncate text-xs text-slate-500">{appointment?.doctor_name}</p>
                        </div>
                    </div>
                </div>

                {patient?.allergy_notes ? (
                    <div className="flex items-start gap-3 border-t border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950 sm:px-5">
                        <AlertTriangleIcon size={20} className="mt-0.5 shrink-0 text-warning" />
                        <div>
                            <p className="font-extrabold">Peringatan alergi pasien</p>
                            <p className="mt-0.5 leading-relaxed">{patient.allergy_notes}</p>
                        </div>
                    </div>
                ) : (
                    <div className="flex items-center gap-2 border-t border-emerald-100 bg-emerald-50/60 px-4 py-2.5 text-xs font-semibold text-emerald-900 sm:px-5">
                        <ShieldCheckIcon size={16} className="text-success" />
                        Tidak ada catatan alergi obat pada identitas pasien.
                    </div>
                )}
            </section>

            <form
                id="rme-form"
                onSubmit={submit}
                className="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]"
                noValidate
            >
                <div className="min-w-0 space-y-5">
                    {form.hasErrors ? (
                        <div className="flex items-start gap-2.5 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
                            <AlertTriangleIcon size={19} className="mt-0.5 shrink-0" />
                            <p className="leading-relaxed">
                                Periksa kembali kolom yang ditandai. Pastikan seluruh data wajib, kode diagnosis, dan resep
                                terisi dengan benar.
                            </p>
                        </div>
                    ) : null}

                    <div className="grid grid-cols-4 gap-1.5 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm lg:hidden" role="tablist" aria-label="Bagian formulir SOAP">
                        {steps.map((step) => {
                            const Icon = step.icon;
                            const isActive = activeStep === step.key;

                            return (
                                <button
                                    key={step.key}
                                    type="button"
                                    role="tab"
                                    aria-selected={isActive}
                                    onClick={() => setActiveStep(step.key)}
                                    className={`flex min-h-[52px] flex-col items-center justify-center gap-1 rounded-xl px-1 text-xs font-extrabold transition ${
                                        isActive ? 'bg-clinical text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50'
                                    }`}
                                >
                                    <Icon size={18} />
                                    {step.key} · {step.label}
                                </button>
                            );
                        })}
                    </div>

                    <section className={`${activeStep === 'S' ? 'block' : 'hidden'} lg:block`}>
                        <SectionCard
                            title="S · Subjektif"
                            description="Anamnesis keluhan utama, riwayat penyakit, dan kebutuhan pasien."
                            icon={FileTextIcon}
                        >
                            <Field
                                label="Keluhan dan anamnesis"
                                htmlFor="subjective_notes"
                                required
                                error={form.errors.subjective_notes}
                                hint="Tuliskan keluhan utama, durasi, faktor pencetus, serta riwayat yang relevan."
                            >
                                <textarea
                                    id="subjective_notes"
                                    rows={6}
                                    value={form.data.subjective_notes}
                                    onChange={(event) => form.setData('subjective_notes', event.target.value)}
                                    placeholder="Contoh: Pasien mengeluh nyeri kepala berdenyut sejak tiga hari..."
                                    aria-invalid={form.errors.subjective_notes ? true : undefined}
                                    className={`field-textarea ${errorClass(form.errors.subjective_notes)}`}
                                />
                            </Field>
                        </SectionCard>
                    </section>

                    <section className={`${activeStep === 'O' ? 'block' : 'hidden'} lg:block`}>
                        <SectionCard
                            title="O · Objektif"
                            description="Tanda vital dan temuan pemeriksaan fisik."
                            icon={ActivityIcon}
                        >
                            <div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                                <Field label="Sistolik" htmlFor="systolic_bp" required error={form.errors.systolic_bp} hint="mmHg">
                                    <input
                                        id="systolic_bp"
                                        type="number"
                                        inputMode="numeric"
                                        min="60"
                                        max="250"
                                        value={form.data.systolic_bp}
                                        onChange={(event) => form.setData('systolic_bp', event.target.value)}
                                        placeholder="120"
                                        className={`field-input tabular-nums ${errorClass(form.errors.systolic_bp)}`}
                                        aria-invalid={form.errors.systolic_bp ? true : undefined}
                                    />
                                </Field>
                                <Field label="Diastolik" htmlFor="diastolic_bp" required error={form.errors.diastolic_bp} hint="mmHg">
                                    <input
                                        id="diastolic_bp"
                                        type="number"
                                        inputMode="numeric"
                                        min="30"
                                        max="160"
                                        value={form.data.diastolic_bp}
                                        onChange={(event) => form.setData('diastolic_bp', event.target.value)}
                                        placeholder="80"
                                        className={`field-input tabular-nums ${errorClass(form.errors.diastolic_bp)}`}
                                        aria-invalid={form.errors.diastolic_bp ? true : undefined}
                                    />
                                </Field>
                                <Field label="Suhu" htmlFor="temperature" required error={form.errors.temperature} hint="Derajat Celsius">
                                    <div className="relative">
                                        <ThermometerIcon size={18} className="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-slate-400" />
                                        <input
                                            id="temperature"
                                            type="number"
                                            inputMode="decimal"
                                            step="0.1"
                                            min="30"
                                            max="45"
                                            value={form.data.temperature}
                                            onChange={(event) => form.setData('temperature', event.target.value)}
                                            placeholder="36.5"
                                            className={`field-input tabular-nums pr-12 ${errorClass(form.errors.temperature)}`}
                                            aria-invalid={form.errors.temperature ? true : undefined}
                                        />
                                    </div>
                                </Field>
                                <Field label="Nadi" htmlFor="pulse_rate" required error={form.errors.pulse_rate} hint="Kali per menit">
                                    <input
                                        id="pulse_rate"
                                        type="number"
                                        inputMode="numeric"
                                        min="30"
                                        max="220"
                                        value={form.data.pulse_rate}
                                        onChange={(event) => form.setData('pulse_rate', event.target.value)}
                                        placeholder="80"
                                        className={`field-input tabular-nums ${errorClass(form.errors.pulse_rate)}`}
                                        aria-invalid={form.errors.pulse_rate ? true : undefined}
                                    />
                                </Field>
                                <Field label="Pernapasan" htmlFor="respiratory_rate" required error={form.errors.respiratory_rate} hint="Kali per menit">
                                    <input
                                        id="respiratory_rate"
                                        type="number"
                                        inputMode="numeric"
                                        min="8"
                                        max="60"
                                        value={form.data.respiratory_rate}
                                        onChange={(event) => form.setData('respiratory_rate', event.target.value)}
                                        placeholder="18"
                                        className={`field-input tabular-nums ${errorClass(form.errors.respiratory_rate)}`}
                                        aria-invalid={form.errors.respiratory_rate ? true : undefined}
                                    />
                                </Field>
                                <div className="hidden rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-3 sm:block">
                                    <p className="flex items-center gap-1.5 text-xs font-extrabold text-slate-600">
                                        <StethoscopeIcon size={15} /> Panduan singkat
                                    </p>
                                    <p className="mt-1 text-[0.7rem] leading-relaxed text-slate-500">
                                        Diastolik harus lebih rendah daripada sistolik. Suhu dicatat satu angka desimal.
                                    </p>
                                </div>
                            </div>

                            <div className="mt-5">
                                <Field
                                    label="Pemeriksaan fisik dan temuan objektif"
                                    htmlFor="objective_notes"
                                    required
                                    error={form.errors.objective_notes}
                                    hint="Catat keadaan umum, pemeriksaan organ, dan temuan penting lainnya."
                                >
                                    <textarea
                                        id="objective_notes"
                                        rows={6}
                                        value={form.data.objective_notes}
                                        onChange={(event) => form.setData('objective_notes', event.target.value)}
                                        placeholder="Contoh: Keadaan umum baik, compos mentis. Tidak ada edema..."
                                        aria-invalid={form.errors.objective_notes ? true : undefined}
                                        className={`field-textarea ${errorClass(form.errors.objective_notes)}`}
                                    />
                                </Field>
                            </div>
                        </SectionCard>
                    </section>

                    <section className={`${activeStep === 'A' ? 'block' : 'hidden'} lg:block`}>
                        <SectionCard
                            title="A · Asesmen"
                            description="Diagnosis ICD-10, tindakan ICD-9-CM, pemeriksaan penunjang, dan persetujuan pasien."
                            icon={ClipboardCheckIcon}
                        >
                            <div className="space-y-5">
                                <Field
                                    label="Diagnosis utama ICD-10"
                                    htmlFor="icd10_code"
                                    required
                                    error={form.errors.icd10_code}
                                    hint="Ketik kode atau nama diagnosis, lalu pilih dari daftar."
                                >
                                    <SearchSelect
                                        id="icd10_code"
                                        options={icd10SelectOptions}
                                        value={form.data.icd10_code}
                                        onChange={(value) => form.setData('icd10_code', value)}
                                        placeholder="Cari ICD-10, misalnya I10 atau hipertensi"
                                        emptyMessage="Diagnosis tidak ditemukan pada katalog."
                                        error={Boolean(form.errors.icd10_code)}
                                    />
                                </Field>

                                <Field
                                    label="Tindakan ICD-9-CM"
                                    htmlFor="icd9_code"
                                    required
                                    error={form.errors.icd9_code}
                                    hint="Pilih tindakan yang benar-benar dilakukan pada kunjungan ini."
                                >
                                    <SearchSelect
                                        id="icd9_code"
                                        options={icd9SelectOptions}
                                        value={form.data.icd9_code}
                                        onChange={(value) => form.setData('icd9_code', value)}
                                        placeholder="Cari tindakan, misalnya pemeriksaan fisik"
                                        emptyMessage="Tindakan tidak ditemukan pada katalog."
                                        error={Boolean(form.errors.icd9_code)}
                                    />
                                </Field>

                                <Field
                                    label="Pemeriksaan penunjang"
                                    htmlFor="supporting_exam_notes"
                                    required
                                    error={form.errors.supporting_exam_notes}
                                    hint="Tuliskan hasil laboratorium, radiologi, atau nyatakan tidak ada."
                                >
                                    <textarea
                                        id="supporting_exam_notes"
                                        rows={4}
                                        value={form.data.supporting_exam_notes}
                                        onChange={(event) => form.setData('supporting_exam_notes', event.target.value)}
                                        placeholder="Contoh: Glukosa darah puasa 126 mg/dL; tidak ada pemeriksaan radiologi."
                                        aria-invalid={form.errors.supporting_exam_notes ? true : undefined}
                                        className={`field-textarea ${errorClass(form.errors.supporting_exam_notes)}`}
                                    />
                                </Field>

                                <div className="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                                    <label htmlFor="consent_given" className="flex cursor-pointer items-start gap-3">
                                        <input
                                            id="consent_given"
                                            type="checkbox"
                                            checked={form.data.consent_given}
                                            onChange={(event) => form.setData('consent_given', event.target.checked)}
                                            className="mt-0.5 h-5 w-5 rounded border-slate-300 text-clinical focus:ring-clinical"
                                            aria-invalid={form.errors.consent_given ? true : undefined}
                                        />
                                        <span>
                                            <span className="block text-sm font-extrabold text-ink">
                                                Persetujuan pasien telah diperoleh
                                            </span>
                                            <span className="mt-0.5 block text-xs leading-relaxed text-slate-500">
                                                Konfirmasi bahwa pasien atau pendamping memahami pemeriksaan dan rencana terapi.
                                            </span>
                                        </span>
                                    </label>
                                    {form.errors.consent_given ? (
                                        <p className="field-error" role="alert">
                                            <AlertTriangleIcon size={16} className="mt-0.5 shrink-0" />
                                            {form.errors.consent_given}
                                        </p>
                                    ) : null}

                                    <div className="mt-4">
                                        <Field
                                            label="Catatan persetujuan"
                                            htmlFor="consent_notes"
                                            required
                                            error={form.errors.consent_notes}
                                        >
                                            <textarea
                                                id="consent_notes"
                                                rows={3}
                                                value={form.data.consent_notes}
                                                onChange={(event) => form.setData('consent_notes', event.target.value)}
                                                placeholder="Contoh: Pasien menyetujui pemeriksaan dan terapi setelah penjelasan manfaat serta efek samping."
                                                aria-invalid={form.errors.consent_notes ? true : undefined}
                                                className={`field-textarea bg-white ${errorClass(form.errors.consent_notes)}`}
                                            />
                                        </Field>
                                    </div>
                                </div>
                            </div>
                        </SectionCard>
                    </section>

                    <section className={`${activeStep === 'P' ? 'block' : 'hidden'} lg:block`}>
                        <SectionCard
                            title="P · Plan"
                            description="Rencana terapi, edukasi, kontrol, serta resep elektronik KFA."
                            icon={PillIcon}
                        >
                            <Field
                                label="Rencana terapi dan edukasi"
                                htmlFor="plan_notes"
                                required
                                error={form.errors.plan_notes}
                                hint="Tuliskan terapi, edukasi, jadwal kontrol, dan tanda bahaya yang perlu dipantau."
                            >
                                <textarea
                                    id="plan_notes"
                                    rows={5}
                                    value={form.data.plan_notes}
                                    onChange={(event) => form.setData('plan_notes', event.target.value)}
                                    placeholder="Contoh: Lanjutkan terapi, edukasi diet, kontrol dua minggu..."
                                    aria-invalid={form.errors.plan_notes ? true : undefined}
                                    className={`field-textarea ${errorClass(form.errors.plan_notes)}`}
                                />
                            </Field>

                            <div className="mt-6 border-t border-line pt-5">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <h3 className="flex items-center gap-2 text-base font-extrabold text-ink">
                                            <PillIcon size={19} className="text-clinical" />
                                            Resep elektronik KFA
                                        </h3>
                                        <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                            Maksimal 10 obat. Dosis dan aturan pakai otomatis terisi dan tetap dapat disesuaikan.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={addPrescription}
                                        disabled={form.data.prescriptions.length >= 10 || kfaOptions.length === 0}
                                        className="btn-secondary min-h-[44px] px-4 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <PlusIcon size={17} /> Tambah obat
                                    </button>
                                </div>

                                {form.errors.prescriptions ? (
                                    <p className="field-error" role="alert">
                                        <AlertTriangleIcon size={16} className="mt-0.5 shrink-0" />
                                        {form.errors.prescriptions}
                                    </p>
                                ) : null}

                                {form.data.prescriptions.length === 0 ? (
                                    <div className="mt-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-6 text-center">
                                        <BeakerIcon size={26} className="mx-auto text-slate-400" />
                                        <p className="mt-2 text-sm font-bold text-slate-600">Belum ada resep</p>
                                        <p className="mt-1 text-xs text-slate-500">Kunjungan tanpa obat tetap dapat disimpan.</p>
                                    </div>
                                ) : (
                                    <div className="mt-4 space-y-3">
                                        {form.data.prescriptions.map((prescription, index) => (
                                            <div
                                                key={`prescription-${index}`}
                                                className="rounded-2xl border border-slate-200 bg-slate-50/60 p-3.5"
                                            >
                                                <div className="flex items-center justify-between gap-3">
                                                    <p className="text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                                                        Obat {index + 1}
                                                    </p>
                                                    <button
                                                        type="button"
                                                        onClick={() => removePrescription(index)}
                                                        className="grid h-9 w-9 place-items-center rounded-xl text-slate-400 transition hover:bg-red-50 hover:text-red-700"
                                                        aria-label={`Hapus obat ${index + 1}`}
                                                    >
                                                        <CloseIcon size={17} />
                                                    </button>
                                                </div>

                                                <div className="mt-2 space-y-3">
                                                    <Field
                                                        label="Nama obat"
                                                        htmlFor={`medication_${index}`}
                                                        required
                                                        error={prescriptionError(index, 'medication_kfa_code')}
                                                    >
                                                        <SearchSelect
                                                            id={`medication_${index}`}
                                                            options={medicationOptions}
                                                            value={prescription.medication_kfa_code}
                                                            onChange={(value) => changeMedication(index, value)}
                                                            placeholder="Cari nama atau kode KFA"
                                                            error={Boolean(prescriptionError(index, 'medication_kfa_code'))}
                                                        />
                                                    </Field>

                                                    <div className="grid gap-3 sm:grid-cols-2">
                                                        <Field
                                                            label="Dosis"
                                                            htmlFor={`dosage_${index}`}
                                                            required
                                                            error={prescriptionError(index, 'dosage')}
                                                        >
                                                            <input
                                                                id={`dosage_${index}`}
                                                                type="text"
                                                                value={prescription.dosage}
                                                                onChange={(event) => updatePrescription(index, 'dosage', event.target.value)}
                                                                placeholder="3 x 1 tablet"
                                                                className={`field-input ${errorClass(prescriptionError(index, 'dosage'))}`}
                                                            />
                                                        </Field>
                                                        <Field
                                                            label="Aturan pakai"
                                                            htmlFor={`instruction_${index}`}
                                                            required
                                                            error={prescriptionError(index, 'instruction_schedule')}
                                                        >
                                                            <input
                                                                id={`instruction_${index}`}
                                                                type="text"
                                                                value={prescription.instruction_schedule}
                                                                onChange={(event) =>
                                                                    updatePrescription(index, 'instruction_schedule', event.target.value)
                                                                }
                                                                placeholder="Sesudah makan"
                                                                className={`field-input ${errorClass(prescriptionError(index, 'instruction_schedule'))}`}
                                                            />
                                                        </Field>
                                                    </div>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </SectionCard>
                    </section>

                    <div className="app-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-2.5 text-xs leading-relaxed text-slate-500">
                            <ShieldCheckIcon size={18} className="mt-0.5 shrink-0 text-success" />
                            <p>
                                Data klinis dienkripsi AES-256. Penyimpanan dan pembaruan akan tercatat permanen pada audit
                                trail.
                            </p>
                        </div>
                        <div className="flex flex-col-reverse gap-2 sm:flex-row">
                            <Link href="/admin/dashboard" className="btn-ghost min-h-[48px] text-sm">
                                Batal
                            </Link>
                            <DrawOutlineButton
                                type="submit"
                                loading={form.processing}
                                disabled={form.processing}
                                className="min-h-[48px] px-5 text-sm"
                            >
                                <CheckCircleIcon size={18} />
                                {isEdit ? 'Simpan perubahan' : 'Simpan RME'}
                            </DrawOutlineButton>
                        </div>
                    </div>
                </div>

                <aside className="space-y-4 xl:sticky xl:top-6 xl:self-start">
                    <section className="app-card overflow-hidden">
                        <div className="flex items-center gap-3 border-b border-line px-4 py-3.5">
                            <span className="grid h-10 w-10 place-items-center rounded-xl bg-hygiene-soft text-hygiene-dark">
                                <CalendarIcon size={19} />
                            </span>
                            <div>
                                <h2 className="text-sm font-extrabold text-ink">Riwayat pasien</h2>
                                <p className="text-xs text-slate-500">Lima kunjungan terakhir</p>
                            </div>
                        </div>
                        <div className="p-4">
                            {patientHistory.length === 0 ? (
                                <p className="rounded-xl bg-slate-50 px-3 py-4 text-center text-xs leading-relaxed text-slate-500">
                                    Belum ada rekam medis sebelumnya untuk pasien ini.
                                </p>
                            ) : (
                                <ol className="space-y-4">
                                    {patientHistory.map((history) => (
                                        <li key={history.record_id} className="relative border-l-2 border-hygiene/20 pl-4">
                                            <span className="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-hygiene" aria-hidden="true" />
                                            <p className="text-xs font-bold text-slate-500">{formatDate(history.visit_date, 'short')}</p>
                                            <p className="mt-0.5 text-sm font-extrabold text-ink">
                                                {history.icd10_code} · {history.icd10_description}
                                            </p>
                                            <p className="mt-0.5 text-xs text-slate-500">
                                                {history.polyclinic_name} · {history.doctor_name}
                                            </p>
                                            {history.medications?.length > 0 ? (
                                                <div className="mt-1.5 flex flex-wrap gap-1">
                                                    {history.medications.slice(0, 3).map((medication, index) => (
                                                        <span
                                                            key={`${history.record_id}-${index}`}
                                                            className="inline-flex max-w-full items-center gap-1 rounded-full bg-slate-100 px-2 py-1 text-[0.65rem] font-semibold text-slate-600"
                                                        >
                                                            <PillIcon size={11} className="shrink-0" />
                                                            <span className="truncate">{medication.name}</span>
                                                        </span>
                                                    ))}
                                                </div>
                                            ) : null}
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </div>
                    </section>

                    {isEdit ? (
                        <section className="app-card overflow-hidden">
                            <div className="flex items-center gap-3 border-b border-line px-4 py-3.5">
                                <span className="grid h-10 w-10 place-items-center rounded-xl bg-clinical-soft text-clinical">
                                    <ShieldCheckIcon size={19} />
                                </span>
                                <div>
                                    <h2 className="text-sm font-extrabold text-ink">Jejak audit RME</h2>
                                    <p className="text-xs text-slate-500">Insert-only, tidak dapat diubah</p>
                                </div>
                            </div>
                            <div className="p-4">
                                {auditLogs.length === 0 ? (
                                    <p className="text-xs leading-relaxed text-slate-500">Belum ada jejak audit untuk rekam medis ini.</p>
                                ) : (
                                    <ul className="space-y-3">
                                        {auditLogs.map((log) => (
                                            <li key={log.log_id} className="rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2.5">
                                                <p className="text-xs font-extrabold text-ink">
                                                    {auditLabels[log.action_type] ?? log.action_type}
                                                </p>
                                                <p className="mt-0.5 text-[0.7rem] text-slate-500">
                                                    {log.actor} · {formatDateTime(log.created_at)}
                                                </p>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>
                        </section>
                    ) : null}

                    {isEdit ? (
                        <section className="app-card p-4">
                            <h2 className="text-sm font-extrabold text-ink">Dokumen terkait</h2>
                            <div className="mt-3 space-y-2">
                                <a
                                    href={`/admin/rme/${record.record_id}/pdf/stream`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="flex min-h-[44px] items-center gap-2 rounded-xl border border-slate-200 px-3 text-sm font-bold text-slate-700 transition hover:border-clinical/30 hover:text-clinical"
                                >
                                    <FileTextIcon size={17} />
                                    Buka resume PDF
                                </a>
                                <a
                                    href={`/admin/rme/${record.record_id}/fhir`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="flex min-h-[44px] items-center gap-2 rounded-xl border border-slate-200 px-3 text-sm font-bold text-slate-700 transition hover:border-clinical/30 hover:text-clinical"
                                >
                                    <ActivityIcon size={17} />
                                    Ekspor FHIR JSON
                                </a>
                            </div>
                        </section>
                    ) : null}

                    <div className="rounded-3xl border border-emerald-200/70 bg-emerald-50/70 p-4">
                        <div className="flex items-start gap-2.5">
                            <ShieldCheckIcon size={19} className="mt-0.5 shrink-0 text-success" />
                            <p className="text-xs leading-relaxed text-emerald-950">
                                Tekan <kbd className="rounded border border-emerald-300 bg-white px-1 py-0.5 text-[0.65rem] font-bold">Ctrl+S</kbd>{' '}
                                untuk menyimpan tanpa meninggalkan formulir. Pasien akan menerima akses resume medis segera
                                setelah tersimpan.
                            </p>
                        </div>
                    </div>
                </aside>
            </form>
        </AdminLayout>
    );
}
