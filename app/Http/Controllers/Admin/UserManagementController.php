<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master pengguna staf dan pasien. Admin hanya mengelola status akun staf
 * serta reset aktivasi pasien tanpa akses ke data klinis.
 */
class UserManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $staff = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_DOKTER])
            ->orderBy('role')
            ->orderBy('full_name')
            ->get()
            ->map(fn (User $user): array => [
                'user_id' => $user->user_id,
                'username' => $user->username,
                'full_name' => $user->full_name,
                'role' => $user->role,
                'sip_number' => $user->sip_number,
                'str_number' => $user->str_number,
                'is_active' => $user->is_active,
                'is_password_set' => $user->is_password_set,
                'created_at' => $user->created_at?->toIso8601String(),
                'updated_at' => $user->updated_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $patients = User::query()
            ->where('role', User::ROLE_PASIEN)
            ->with('patient')
            ->orderBy('full_name')
            ->limit(100)
            ->get()
            ->map(fn (User $user): array => [
                'user_id' => $user->user_id,
                'nik' => $user->nik,
                'full_name' => $user->full_name,
                'is_active' => $user->is_active,
                'is_password_set' => $user->is_password_set,
                'no_rm' => $user->patient?->no_rm,
                'patient_id' => $user->patient?->patient_id,
                'phone_number' => $user->patient?->phone_number,
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Users', [
            'staff' => $staff,
            'patients' => $patients,
            'currentUserId' => $request->user()?->user_id,
            'stats' => [
                'totalStaff' => count($staff),
                'activeStaff' => collect($staff)->where('is_active', true)->count(),
                'doctors' => collect($staff)->where('role', User::ROLE_DOKTER)->count(),
                'patients' => User::query()->where('role', User::ROLE_PASIEN)->count(),
            ],
        ]);
    }

    public function toggleStatus(
        Request $request,
        User $user,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        if (! in_array($user->role, [User::ROLE_ADMIN, User::ROLE_DOKTER], true)) {
            return back()->with('error', 'Hanya akun staf yang dapat diubah status keaktifannya.');
        }

        if ($user->user_id === $actor->user_id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if ($user->isAdmin() && $user->is_active) {
            $activeAdmins = User::query()
                ->where('role', User::ROLE_ADMIN)
                ->where('is_active', true)
                ->count();

            if ($activeAdmins <= 1) {
                return back()->with('error', 'Minimal harus ada satu administrator aktif.');
            }
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $auditTrail->record(
            $user->is_active ? AuditLog::ACTION_ACTIVATE_STAFF : AuditLog::ACTION_DEACTIVATE_ACCOUNT,
            'user:'.$user->user_id,
            $actor,
            'Status keaktifan staf diubah melalui manajemen pengguna.',
        );

        return back()->with(
            'success',
            $user->is_active
                ? "Akun {$user->full_name} berhasil diaktifkan kembali."
                : "Akun {$user->full_name} berhasil dinonaktifkan.",
        );
    }
}
