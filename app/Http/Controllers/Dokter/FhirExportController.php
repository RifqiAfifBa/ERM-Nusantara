<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MedicalRecord;
use App\Models\User;
use App\Services\AuditTrail;
use App\Services\SatuSehatFhirService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ekspor Bundle FHIR R4 hanya untuk dokter pemilik rekam medis.
 */
class FhirExportController extends Controller
{
    public function show(
        Request $request,
        MedicalRecord $record,
        SatuSehatFhirService $fhirService,
        AuditTrail $auditTrail,
    ): Response {
        /** @var User $doctor */
        $doctor = $request->user();
        $record->loadMissing('encounter');

        if ((int) $record->doctor_id !== (int) $doctor->user_id
            && (int) $record->encounter?->doctor_id !== (int) $doctor->user_id) {
            abort(403, 'Dokumen rekam medis ini bukan milik dokter yang sedang bertugas.');
        }

        $auditTrail->record(
            AuditLog::ACTION_EXPORT_FHIR,
            'record:'.$record->record_id,
        );

        $payload = json_encode(
            $fhirService->bundle($record),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        return response($payload, 200, [
            'Content-Type' => 'application/fhir+json; charset=UTF-8',
        ]);
    }
}
