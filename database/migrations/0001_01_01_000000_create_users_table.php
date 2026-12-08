<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel pengguna menyatukan akun admin dan pasien agar RBAC tetap sederhana.
 * Kolom password memakai nama password_hash sesuai PRD dan diisi Bcrypt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id('user_id');
            $table->string('nik', 16)->nullable()->unique();
            $table->string('username', 50)->nullable()->unique();
            $table->string('password_hash')->nullable();
            $table->string('full_name', 100);
            $table->enum('role', ['ADMIN', 'PASIEN'])->default('PASIEN');
            $table->boolean('is_password_set')->default(false);
            $table->timestamps();

            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
