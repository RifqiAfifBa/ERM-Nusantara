<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identitas demografi pasien. Catatan alergi disimpan terenkripsi di kolom teks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id('patient_id');
            $table->string('nik', 16)->unique();
            $table->string('full_name', 100);
            $table->date('birth_date');
            $table->string('phone_number', 20)->nullable();
            $table->text('allergy_notes')->nullable();
            $table->timestamps();

            $table->index('full_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
