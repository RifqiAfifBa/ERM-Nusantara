<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rekam medis SOAP lengkap dengan 10 bidang data Permenkes 24/2022.
 * Kolom teks klinis dienkripsi oleh cast Eloquent AES-256 sebelum masuk SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id('record_id');
            $table->foreignId('encounter_id')
                ->unique()
                ->constrained('encounters', 'encounter_id')
                ->cascadeOnDelete();
            $table->foreignId('patient_id')
                ->constrained('patients', 'patient_id')
                ->cascadeOnDelete();
            $table->text('subjective_notes');
            $table->text('objective_notes');
            $table->string('icd10_code', 10);
            $table->string('icd10_description', 255);
            $table->string('icd9_code', 10)->nullable();
            $table->string('icd9_description', 255)->nullable();
            $table->text('supporting_exam_notes')->nullable();
            $table->boolean('consent_given')->default(false);
            $table->text('consent_notes')->nullable();
            $table->text('plan_notes');
            $table->string('doctor_signature', 255)->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'created_at']);
            $table->index('icd10_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};
