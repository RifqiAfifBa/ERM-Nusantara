<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Audit log tidak memiliki updated_at. Guard model dan trigger SQLite
 * memastikan baris audit tidak bisa diubah atau dihapus.
 */
#[Fillable(['user_id', 'action_type', 'target_resource', 'reason', 'ip_address', 'created_at'])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    public const ACTION_CREATE_RME = 'CREATE_RME';

    public const ACTION_UPDATE_RME = 'UPDATE_RME';

    public const ACTION_VIEW_RME = 'VIEW_RME';

    public const ACTION_RESET_PASSWORD = 'RESET_PASSWORD';

    public const ACTION_ACTIVATE_ACCOUNT = 'ACTIVATE_ACCOUNT';

    public const ACTION_UPDATE_PASSWORD = 'UPDATE_PASSWORD';

    public const ACTION_UPDATE_PROFILE = 'UPDATE_PROFILE';

    public const ACTION_CREATE_APPOINTMENT = 'CREATE_APPOINTMENT';

    public const ACTION_CALL_QUEUE = 'CALL_QUEUE';

    public const ACTION_CANCEL_QUEUE = 'CANCEL_QUEUE';

    public const ACTION_SKIP_QUEUE = 'SKIP_QUEUE';

    public const ACTION_BREAK_GLASS = 'BREAK_GLASS';

    public const ACTION_CREATE_REFERRAL = 'CREATE_REFERRAL';

    public const ACTION_EXPORT_FHIR = 'EXPORT_FHIR';

    public const ACTION_EXPORT_PDF = 'EXPORT_PDF';

    public const ACTION_CREATE_CERTIFICATE = 'CREATE_CERTIFICATE';

    public const ACTION_UPDATE_CERTIFICATE = 'UPDATE_CERTIFICATE';

    public const ACTION_EXPORT_CERTIFICATE_PDF = 'EXPORT_CERTIFICATE_PDF';

    public const ACTION_DEACTIVATE_ACCOUNT = 'DEACTIVATE_ACCOUNT';

    public const ACTION_ACTIVATE_STAFF = 'ACTIVATE_STAFF';

    public const ACTION_UPDATE_SETTINGS = 'UPDATE_SETTINGS';

    protected $primaryKey = 'log_id';

    public $timestamps = false;

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Audit log bersifat immutable dan tidak boleh diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('Audit log bersifat immutable dan tidak boleh dihapus.');
        });
    }
}
