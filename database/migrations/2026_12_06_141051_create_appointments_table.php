<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Antrean kunjungan harian. Nomor antrean unik per tanggal agar tidak bentrok.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id('appointment_id');
            $table->foreignId('patient_id')
                ->constrained('patients', 'patient_id')
                ->cascadeOnDelete();
            $table->string('queue_number', 10);
            $table->string('polyclinic_name', 50);
            $table->string('doctor_name', 100);
            $table->enum('status', ['WAITING', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'])
                ->default('WAITING');
            $table->date('visit_date');
            $table->timestamps();

            $table->unique(['visit_date', 'queue_number']);
            $table->index(['visit_date', 'status']);
            $table->index(['patient_id', 'visit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
