<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_certificates', function (Blueprint $table) {
            $table->id('certificate_id');
            $table->foreignId('record_id')
                ->constrained('medical_records', 'record_id')
                ->cascadeOnDelete();
            $table->foreignId('patient_id')
                ->constrained('patients', 'patient_id')
                ->cascadeOnDelete();
            $table->foreignId('doctor_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->string('certificate_number', 60)->unique();
            $table->string('type', 30);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedSmallInteger('rest_days')->nullable();
            $table->string('purpose', 200)->nullable();
            $table->text('notes')->nullable();
            $table->string('doctor_signature', 150);
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'type', 'created_at']);
            $table->index(['doctor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_certificates');
    }
};
