<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi area admin, dokter, dan pasien sesuai peran aktif pada sesi.
 */
class EnsureRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->guest($this->loginRouteFor($role));
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route($this->loginRouteName($user->role))
                ->with('error', 'Akun Anda dinonaktifkan. Hubungi administrator fasilitas.');
        }

        if ($user->role !== $role) {
            return redirect()
                ->to(route($user->homeRouteName()))
                ->with('error', 'Akses ditolak. Peran akun Anda tidak sesuai untuk halaman tersebut.');
        }

        if ($user->isDokter() && ! $user->is_password_set) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('dokter.login')
                ->with('error', 'Akun dokter belum memiliki kata sandi aktif.');
        }

        return $next($request);
    }

    private function loginRouteFor(string $role): string
    {
        return match ($role) {
            User::ROLE_ADMIN => route('admin.login'),
            User::ROLE_DOKTER => route('dokter.login'),
            default => route('pasien.login'),
        };
    }

    private function loginRouteName(string $role): string
    {
        return match ($role) {
            User::ROLE_ADMIN => 'admin.login',
            User::ROLE_DOKTER => 'dokter.login',
            default => 'pasien.login',
        };
    }
}
