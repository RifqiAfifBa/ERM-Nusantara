<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MedicalRecord;
use App\Services\AuditTrail;
use App\Services\SatuSehatFhirService;
use Illuminate\Http\Response;

/**
 * Endpoint ekspor Bundle FHIR R4 untuk satu kunjungan.
 */
class FhirExportController extends Controller
{
    public function show(
        MedicalRecord $record,
        SatuSehatFhirService $fhirService,
        AuditTrail $auditTrail,
    ): Response {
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
