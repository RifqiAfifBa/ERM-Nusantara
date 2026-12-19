<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mengakhiri sesi dan mengarahkan pengguna ke portal publik.
 */
class LogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $role = $request->user()?->role;

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route(match ($role) {
                User::ROLE_ADMIN => 'admin.login',
                User::ROLE_DOKTER => 'dokter.login',
                default => 'pasien.login',
            })
            ->with('success', 'Anda telah keluar dari sistem dengan aman.');
    }
}
