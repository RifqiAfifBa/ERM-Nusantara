<?php

use App\Support\ClinicCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sip_number', 50)->nullable()->after('role');
            $table->string('str_number', 50)->nullable()->after('sip_number');
            $table->boolean('is_active')->default(true)->after('is_password_set');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['ADMIN', 'DOKTER', 'PASIEN'])->default('PASIEN')->change();
        });

        $this->seedDoctorAccounts();

        Schema::table('patients', function (Blueprint $table) {
            $table->string('no_rm', 20)->nullable()->after('nik');
        });

        $this->backfillPatientNumbers();

        Schema::table('patients', function (Blueprint $table) {
            $table->unique('no_rm');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedTinyInteger('call_count')->default(0)->after('status');
            $table->boolean('is_emergency')->default(false)->after('call_count');
            $table->timestamp('called_at')->nullable()->after('is_emergency');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('status', ['WAITING', 'IN_PROGRESS', 'COMPLETED', 'SKIPPED', 'CANCELLED'])
                ->default('WAITING')
                ->change();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->index(['doctor_name', 'visit_date', 'status'], 'appointments_doctor_day_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appointments_doctor_day_status_index');
        });

        DB::table('users')->where('role', 'DOKTER')->update(['role' => 'PASIEN']);

        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('status', ['WAITING', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'])
                ->default('WAITING')
                ->change();
            $table->dropColumn(['call_count', 'is_emergency', 'called_at']);
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->dropUnique('patients_no_rm_unique');
            $table->dropColumn('no_rm');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['ADMIN', 'PASIEN'])->default('PASIEN')->change();
            $table->dropColumn(['sip_number', 'str_number', 'is_active']);
        });
    }

    private function seedDoctorAccounts(): void
    {
        $catalog = app(ClinicCatalog::class);
        $password = (string) config('clinic.demo.doctor.password', 'dokter123');
        $now = now();

        foreach ($catalog->doctors() as $doctor) {
            $exists = DB::table('users')->where('username', $doctor['username'])->exists();

            if ($exists) {
                continue;
            }

            DB::table('users')->insert([
                'nik' => null,
                'username' => $doctor['username'],
                'password_hash' => Hash::make($password),
                'full_name' => $doctor['name'],
                'role' => 'DOKTER',
                'sip_number' => $doctor['sip_number'],
                'str_number' => $doctor['str_number'],
                'is_password_set' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function backfillPatientNumbers(): void
    {
        $patients = DB::table('patients')->orderBy('patient_id')->get(['patient_id', 'created_at']);

        foreach ($patients as $patient) {
            $year = $patient->created_at
                ? Carbon::parse($patient->created_at)->format('Y')
                : now()->format('Y');

            $noRm = 'RM-'.$year.'-'.str_pad((string) $patient->patient_id, 6, '0', STR_PAD_LEFT);

            DB::table('patients')
                ->where('patient_id', $patient->patient_id)
                ->update(['no_rm' => $noRm]);
        }
    }
};
