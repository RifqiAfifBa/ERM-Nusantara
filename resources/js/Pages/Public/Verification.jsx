import { CheckCircleIcon, LockIcon, ShieldCheckIcon, XCircleIcon } from '../../Components/Icons';
import GuestLayout from '../../Components/GuestLayout';
import { formatDate, formatDateTime } from '../../lib/format';

function DataRow({ label, children }) {
    return (
        <div className="grid gap-1 border-b border-line py-3 last:border-0 sm:grid-cols-[10rem_1fr] sm:gap-4">
            <dt className="text-xs font-extrabold uppercase tracking-[0.1em] text-slate-400">{label}</dt>
            <dd className="text-sm font-semibold leading-relaxed text-slate-700">{children}</dd>
        </div>
    );
}

export default function PublicVerification({
    valid,
    documentType = 'resume',
    verification,
    patient,
    record,
    certificate,
    facility,
}) {
    const isCertificate = documentType === 'certificate';
    const docHeading = isCertificate
        ? `${certificate?.type_label ?? 'Surat keterangan medis'} terverifikasi`
        : 'Resume medis terverifikasi';

    return (
        <GuestLayout title={isCertificate ? 'Verifikasi Surat Medis' : 'Verifikasi Resume Medis'} maxWidth="max-w-4xl">
            <div className="my-auto py-4">
                {!valid ? (
                    <div className="overflow-hidden rounded-[2rem] border border-red-200 bg-white shadow-dock">
                        <div className="bg-red-50 px-6 py-8 text-center">
                            <span className="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-white text-red-600 shadow-sm">
                                <XCircleIcon size={30} />
                            </span>
                            <h1 className="mt-5 text-2xl font-extrabold tracking-tight text-red-950 sm:text-3xl">
                                Dokumen tidak dapat diverifikasi
                            </h1>
                            <p className="mx-auto mt-2 max-w-lg text-sm leading-relaxed text-red-800">
                                Tautan tidak valid, sudah kedaluwarsa, atau dokumen bukan berasal dari sistem RME-Nusantara.
                            </p>
                        </div>
                        <div className="p-6 text-center text-xs leading-relaxed text-slate-500">
                            Minta pemilik dokumen membuka paspor QR terbaru dari portal pasien.
                        </div>
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-[2rem] border border-white/80 bg-white shadow-dock">
                        <header className="relative overflow-hidden bg-gradient-to-br from-hygiene-dark via-clinical-dark to-ink px-5 py-7 text-white sm:px-8">
                            <div className="medical-grid pointer-events-none absolute inset-0 opacity-20" aria-hidden="true" />
                            <div className="absolute -right-16 -top-20 h-56 w-56 rounded-full bg-hygiene/30 blur-3xl" aria-hidden="true" />
                            <div className="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <span className="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 text-[0.65rem] font-extrabold uppercase tracking-[0.16em] text-white/80">
                                        <ShieldCheckIcon size={14} /> Verifikasi publik
                                    </span>
                                    <h1 className="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">
                                        {docHeading}
                                    </h1>
                                    <p className="mt-1.5 max-w-xl text-sm leading-relaxed text-white/65">
                                        Tautan bertanda tangan ini diterbitkan oleh {facility?.name ?? 'Rumah Sakit Nusantara Sehat'}.
                                    </p>
                                </div>
                                <span className="inline-flex w-fit items-center gap-2 rounded-2xl bg-emerald-400/15 px-4 py-3 text-sm font-extrabold text-emerald-100 ring-1 ring-inset ring-emerald-300/30">
                                    <CheckCircleIcon size={20} /> Valid
                                </span>
                            </div>
                        </header>

                        <div className="px-5 py-6 sm:px-8 sm:py-7">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="rounded-2xl border border-clinical/15 bg-clinical-soft/50 p-4">
                                    <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.14em] text-clinical">
                                        Kode verifikasi
                                    </p>
                                    <p className="mt-1.5 break-all font-mono text-lg font-extrabold tracking-wider text-ink">
                                        {verification?.code}
                                    </p>
                                </div>
                                <div className="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4">
                                    <p className="text-[0.65rem] font-extrabold uppercase tracking-[0.14em] text-emerald-800">
                                        Diperiksa pada
                                    </p>
                                    <p className="mt-1.5 text-sm font-bold text-emerald-950">
                                        {formatDateTime(verification?.checked_at)}
                                    </p>
                                    {verification?.valid_until ? (
                                        <p className="mt-1 text-xs text-emerald-800">
                                            Tautan berlaku hingga {formatDateTime(verification.valid_until)}
                                        </p>
                                    ) : null}
                                </div>
                            </div>

                            <div className="mt-6 grid gap-5 lg:grid-cols-2">
                                <section>
                                    <h2 className="flex items-center gap-2 text-sm font-extrabold uppercase tracking-[0.1em] text-slate-500">
                                        <LockIcon size={16} /> Identitas tersamar
                                    </h2>
                                    <div className="mt-3 rounded-2xl border border-slate-200 px-4">
                                        <dl>
                                            <DataRow label="Nama">{patient?.masked_name}</DataRow>
                                            <DataRow label="NIK">{patient?.masked_nik}</DataRow>
                                            <DataRow label="Tahun lahir">{patient?.birth_year ?? '-'}</DataRow>
                                        </dl>
                                    </div>
                                </section>

                                <section>
                                    <h2 className="flex items-center gap-2 text-sm font-extrabold uppercase tracking-[0.1em] text-slate-500">
                                        <ShieldCheckIcon size={16} /> {isCertificate ? 'Data surat' : 'Data kunjungan'}
                                    </h2>
                                    <div className="mt-3 rounded-2xl border border-slate-200 px-4">
                                        {isCertificate ? (
                                            <dl>
                                                <DataRow label="Nomor surat">
                                                    <span className="font-mono">{certificate?.certificate_number}</span>
                                                </DataRow>
                                                <DataRow label="Jenis">{certificate?.type_label}</DataRow>
                                                {certificate?.type === 'SICK_LEAVE' && certificate?.start_date ? (
                                                    <DataRow label="Istirahat">
                                                        {certificate.rest_days} hari ({formatDate(certificate.start_date, 'short')} –{' '}
                                                        {formatDate(certificate.end_date, 'short')})
                                                    </DataRow>
                                                ) : null}
                                                {certificate?.purpose ? (
                                                    <DataRow label="Keperluan">{certificate.purpose}</DataRow>
                                                ) : null}
                                                <DataRow label="Poliklinik">{certificate?.polyclinic_name}</DataRow>
                                                <DataRow label="Dokter">{certificate?.doctor_name}</DataRow>
                                                <DataRow label="SIP dokter">
                                                    <span className="font-mono">{certificate?.doctor_sip_number ?? '-'}</span>
                                                    {certificate?.doctor_str_number ? (
                                                        <span className="block font-mono text-xs text-slate-500">
                                                            STR {certificate.doctor_str_number}
                                                        </span>
                                                    ) : null}
                                                </DataRow>
                                                <DataRow label="Ditandatangani">
                                                    {formatDateTime(certificate?.signed_at)}
                                                </DataRow>
                                            </dl>
                                        ) : (
                                            <dl>
                                                <DataRow label="Tanggal">{formatDate(record?.visit_date, 'full')}</DataRow>
                                                <DataRow label="Poliklinik">{record?.polyclinic_name}</DataRow>
                                                <DataRow label="Dokter">{record?.doctor_name}</DataRow>
                                                <DataRow label="Diagnosis">
                                                    <span className="font-mono text-clinical">{record?.icd10_code}</span>
                                                    <span> · {record?.icd10_description}</span>
                                                </DataRow>
                                                <DataRow label="SIP dokter">
                                                    <span className="font-mono">{record?.doctor_sip_number ?? '-'}</span>
                                                    {record?.doctor_str_number ? (
                                                        <span className="block font-mono text-xs text-slate-500">
                                                            STR {record.doctor_str_number}
                                                        </span>
                                                    ) : null}
                                                </DataRow>
                                                {record?.referral_type && record.referral_type !== 'NONE' ? (
                                                    <DataRow label="Rujukan">
                                                        {record.referral_type === 'INTERN' ? 'Internal' : 'Eksternal'}
                                                        {record.referral_target ? ` · ${record.referral_target}` : ''}
                                                    </DataRow>
                                                ) : null}
                                                {record?.consent_count > 0 ? (
                                                    <DataRow label="Informed consent">
                                                        {record.consent_count} persetujuan tindakan tersimpan
                                                    </DataRow>
                                                ) : null}
                                                <DataRow label="Ditandatangani">
                                                    {formatDateTime(record?.signed_at)}
                                                </DataRow>
                                            </dl>
                                        )}
                                    </div>
                                </section>
                            </div>

                            <div className="mt-6 rounded-2xl bg-slate-50 px-4 py-4">
                                <div className="flex items-start gap-2.5 text-xs leading-relaxed text-slate-600">
                                    <ShieldCheckIcon size={17} className="mt-0.5 shrink-0 text-success" />
                                    <p>
                                        Halaman ini hanya menampilkan data terbatas untuk membuktikan keaslian dokumen. Isi lengkap
                                        rekam medis hanya dapat diakses oleh pasien melalui sesi portal dan tenaga kesehatan berwenang.
                                    </p>
                                </div>
                            </div>

                            <div className="mt-5 border-t border-line pt-4 text-center">
                                <p className="text-xs font-semibold text-slate-500">
                                    {facility?.name} · {facility?.address}
                                </p>
                                <p className="mt-1 text-[0.7rem] text-slate-400">
                                    Kode fasilitas {facility?.facility_code ?? '-'} · {facility?.phone ?? ''}
                                </p>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </GuestLayout>
    );
}
