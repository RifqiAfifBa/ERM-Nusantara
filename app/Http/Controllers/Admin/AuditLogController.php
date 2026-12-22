<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Audit trail hanya dapat dibaca. Trigger basis data menolak perubahan dan penghapusan.
 */
class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', Rule::in(array_keys($this->actionLabels()))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $search = trim((string) ($filters['q'] ?? ''));

        $logs = AuditLog::query()
            ->with('user')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('target_resource', 'like', '%'.$search.'%')
                        ->orWhere('reason', 'like', '%'.$search.'%')
                        ->orWhere('ip_address', 'like', '%'.$search.'%')
                        ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                            $userQuery->where('full_name', 'like', '%'.$search.'%')
                                ->orWhere('username', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($filters['action'] ?? null, fn (Builder $query, string $action) => $query->where('action_type', $action))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (AuditLog $log): array => [
                'log_id' => $log->log_id,
                'action_type' => $log->action_type,
                'action_label' => $this->actionLabels()[$log->action_type] ?? $log->action_type,
                'target_resource' => $log->target_resource,
                'reason' => $log->reason,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at?->toIso8601String(),
                'actor' => $log->user === null ? 'Sistem' : [
                    'user_id' => $log->user->user_id,
                    'full_name' => $log->user->full_name,
                    'username' => $log->user->username,
                    'role' => $log->user->role,
                ],
            ]);

        return Inertia::render('Admin/AuditLog', [
            'logs' => $logs,
            'filters' => [
                'q' => $search,
                'action' => $filters['action'] ?? '',
                'date_from' => $filters['date_from'] ?? '',
                'date_to' => $filters['date_to'] ?? '',
            ],
            'actions' => collect($this->actionLabels())
                ->map(fn (string $label, string $value): array => [
                    'value' => $value,
                    'label' => $label,
                ])
                ->values(),
            'summary' => [
                'total' => AuditLog::query()->count(),
                'today' => AuditLog::query()->whereDate('created_at', today())->count(),
                'actors' => AuditLog::query()->distinct()->count('user_id'),
            ],
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function actionLabels(): array
    {
        return [
            AuditLog::ACTION_CREATE_RME => 'Buat rekam medis',
            AuditLog::ACTION_UPDATE_RME => 'Perbarui rekam medis',
            AuditLog::ACTION_VIEW_RME => 'Lihat rekam medis',
            AuditLog::ACTION_RESET_PASSWORD => 'Reset kata sandi',
            AuditLog::ACTION_ACTIVATE_ACCOUNT => 'Aktivasi akun',
            AuditLog::ACTION_UPDATE_PASSWORD => 'Ubah kata sandi',
            AuditLog::ACTION_UPDATE_PROFILE => 'Ubah profil',
            AuditLog::ACTION_CREATE_APPOINTMENT => 'Daftarkan antrean',
            AuditLog::ACTION_CALL_QUEUE => 'Panggil antrean',
            AuditLog::ACTION_CANCEL_QUEUE => 'Batalkan antrean',
            AuditLog::ACTION_SKIP_QUEUE => 'Tandai terlewat',
            AuditLog::ACTION_BREAK_GLASS => 'Akses darurat break-glass',
            AuditLog::ACTION_CREATE_REFERRAL => 'Buat rujukan',
            AuditLog::ACTION_EXPORT_FHIR => 'Ekspor FHIR',
            AuditLog::ACTION_EXPORT_PDF => 'Unduh PDF resume',
            AuditLog::ACTION_CREATE_CERTIFICATE => 'Terbitkan surat medis',
            AuditLog::ACTION_UPDATE_CERTIFICATE => 'Perbarui surat medis',
            AuditLog::ACTION_EXPORT_CERTIFICATE_PDF => 'Unduh PDF surat medis',
            AuditLog::ACTION_DEACTIVATE_ACCOUNT => 'Nonaktifkan akun',
            AuditLog::ACTION_ACTIVATE_STAFF => 'Aktifkan akun staf',
            AuditLog::ACTION_UPDATE_SETTINGS => 'Ubah pengaturan',
        ];
    }
}
