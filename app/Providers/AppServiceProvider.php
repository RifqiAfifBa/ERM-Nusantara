<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Membatasi percobaan login per akun dan IP untuk mencegah brute force.
        RateLimiter::for('login', function (Request $request): Limit {
            $identity = (string) ($request->input('username')
                ?: $request->input('nik')
                ?: $request->ip());

            return Limit::perMinute(5)
                ->by(Str::lower($identity).'|'.$request->ip())
                ->response(function (Request $request, array $headers) {
                    return redirect()
                        ->back()
                        ->withInput($request->only('username', 'nik'))
                        ->withErrors([
                            'throttle' => 'Terlalu banyak percobaan masuk. Tunggu satu menit lalu coba lagi.',
                        ])
                        ->withHeaders($headers);
                });
        });
    }
}
