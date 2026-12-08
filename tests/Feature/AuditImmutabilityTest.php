<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class AuditImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_cannot_be_updated_through_model(): void
    {
        $log = AuditLog::factory()->create([
            'action_type' => AuditLog::ACTION_CREATE_RME,
        ]);

        $this->expectException(LogicException::class);

        $log->update(['action_type' => AuditLog::ACTION_UPDATE_RME]);
    }

    public function test_audit_log_cannot_be_deleted_through_model(): void
    {
        $log = AuditLog::factory()->create();

        $this->expectException(LogicException::class);

        $log->delete();
    }

    public function test_database_trigger_blocks_direct_update(): void
    {
        $log = AuditLog::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('audit_logs')
            ->where('log_id', $log->log_id)
            ->update(['action_type' => AuditLog::ACTION_UPDATE_RME]);
    }

    public function test_database_trigger_blocks_direct_delete(): void
    {
        $log = AuditLog::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('audit_logs')
            ->where('log_id', $log->log_id)
            ->delete();
    }

    public function test_audit_log_has_no_updated_at_and_still_accepts_new_rows(): void
    {
        $this->assertFalse(Schema::hasColumn('audit_logs', 'updated_at'));

        $newLog = AuditLog::factory()->create([
            'action_type' => AuditLog::ACTION_RESET_PASSWORD,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'log_id' => $newLog->log_id,
            'action_type' => AuditLog::ACTION_RESET_PASSWORD,
        ]);
    }
}
