<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('encounters', function (Blueprint $table) {
            $table->foreignId('doctor_id')
                ->nullable()
                ->after('patient_id')
                ->constrained('users', 'user_id')
                ->nullOnDelete();
        });

        Schema::table('medical_records', function (Blueprint $table) {
            $table->foreignId('doctor_id')
                ->nullable()
                ->after('patient_id')
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->string('referral_type', 20)->default('NONE')->after('consent_notes');
            $table->string('referral_target', 100)->nullable()->after('referral_type');
        });

        Schema::create('informed_consents', function (Blueprint $table) {
            $table->id('consent_id');
            $table->foreignId('encounter_id')
                ->constrained('encounters', 'encounter_id')
                ->cascadeOnDelete();
            $table->foreignId('patient_id')
                ->constrained('patients', 'patient_id')
                ->cascadeOnDelete();
            $table->string('procedure_icd9_code', 20);
            $table->string('procedure_name', 255);
            $table->longText('patient_signature_data');
            $table->boolean('is_agreed')->default(true);
            $table->timestamps();

            $table->index(['patient_id', 'created_at']);
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->text('reason')->nullable()->after('target_resource');
        });

        $this->backfillDoctorOwnership();
    }

    public function down(): void
    {
        Schema::dropIfExists('informed_consents');

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropColumn('reason');
        });

        Schema::table('medical_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('doctor_id');
            $table->dropColumn(['referral_type', 'referral_target']);
        });

        Schema::table('encounters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('doctor_id');
        });
    }

    private function backfillDoctorOwnership(): void
    {
        $encounters = DB::table('encounters')
            ->join('appointments', 'appointments.appointment_id', '=', 'encounters.appointment_id')
            ->join('users', function ($join): void {
                $join->on('users.full_name', '=', 'appointments.doctor_name')
                    ->where('users.role', '=', 'DOKTER');
            })
            ->select('encounters.encounter_id', 'users.user_id')
            ->get();

        foreach ($encounters as $encounter) {
            DB::table('encounters')
                ->where('encounter_id', $encounter->encounter_id)
                ->update(['doctor_id' => $encounter->user_id]);
        }

        $records = DB::table('medical_records')
            ->join('encounters', 'encounters.encounter_id', '=', 'medical_records.encounter_id')
            ->whereNotNull('encounters.doctor_id')
            ->select('medical_records.record_id', 'encounters.doctor_id')
            ->get();

        foreach ($records as $record) {
            DB::table('medical_records')
                ->where('record_id', $record->record_id)
                ->update(['doctor_id' => $record->doctor_id]);
        }
    }
};
