<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Resep elektronik KFA. Nama obat, dosis, dan jadwal dienkripsi saat disimpan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id('prescription_id');
            $table->foreignId('record_id')
                ->constrained('medical_records', 'record_id')
                ->cascadeOnDelete();
            $table->string('medication_kfa_code', 50);
            $table->text('medication_name');
            $table->text('dosage');
            $table->text('instruction_schedule');
            $table->timestamps();

            $table->index('medication_kfa_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};
