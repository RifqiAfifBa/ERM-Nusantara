<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi area admin dan pasien sesuai peran pada sesi.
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
            return redirect()->guest(
                $role === User::ROLE_ADMIN ? route('admin.login') : route('pasien.login'),
            );
        }

        if ($user->role !== $role) {
            $destination = $user->isAdmin()
                ? route('admin.dashboard')
                : route('pasien.dashboard');

            return redirect()
                ->to($destination)
                ->with('error', 'Akses ditolak. Peran akun Anda tidak sesuai untuk halaman tersebut.');
        }

        return $next($request);
    }
}
