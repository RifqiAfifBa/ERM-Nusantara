<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use LogicException;

/**
 * Satu pintu pencatatan audit agar IP, aktor, dan target konsisten.
 */
class AuditTrail
{
    public function record(
        string $actionType,
        string $targetResource,
        ?User $actor = null,
        ?string $reason = null,
    ): AuditLog {
        $actor ??= Auth::user();

        if (! $actor instanceof User) {
            throw new LogicException('Audit trail membutuhkan pengguna yang terautentikasi.');
        }

        return AuditLog::create([
            'user_id' => $actor->user_id,
            'action_type' => $actionType,
            'target_resource' => Str::limit($targetResource, 100, ''),
            'reason' => $reason === null ? null : Str::limit($reason, 1000, ''),
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'created_at' => now(),
        ]);
    }
}
