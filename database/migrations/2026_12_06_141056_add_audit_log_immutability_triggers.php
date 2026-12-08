<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Trigger SQLite menolak UPDATE dan DELETE pada audit_logs.
 * Ini melengkapi guard Eloquent sehingga manipulasi langsung lewat SQL pun gagal.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER IF NOT EXISTS audit_logs_prevent_update
            BEFORE UPDATE ON audit_logs
            BEGIN
                SELECT RAISE(ABORT, 'Audit log bersifat immutable dan tidak boleh diubah.');
            END;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER IF NOT EXISTS audit_logs_prevent_delete
            BEFORE DELETE ON audit_logs
            BEGIN
                SELECT RAISE(ABORT, 'Audit log bersifat immutable dan tidak boleh dihapus.');
            END;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_prevent_update;');
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_prevent_delete;');
    }
};
