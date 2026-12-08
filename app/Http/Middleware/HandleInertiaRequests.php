<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Membagikan identitas sesi, flash message, dan identitas fasilitas ke seluruh halaman React.
 */
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user === null ? null : [
                    'user_id' => $user->user_id,
                    'full_name' => $user->full_name,
                    'username' => $user->username,
                    'nik' => $user->nik,
                    'role' => $user->role,
                    'is_password_set' => $user->is_password_set,
                ],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'app' => [
                'name' => config('app.name'),
                'version' => '1.0.0',
                'hospital' => config('clinic.hospital'),
            ],
            'demo' => app()->environment(['local', 'testing'])
                ? config('clinic.demo')
                : null,
        ];
    }
}
