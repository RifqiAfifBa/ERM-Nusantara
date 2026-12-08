<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#005A9C">
        <meta name="description" content="RME-Nusantara, rekam medis elektronik yang mudah diakses lintas generasi.">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title inertia>{{ config('app.name', 'RME-Nusantara') }}</title>

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @inertiaHead
    </head>
    <body class="bg-canvas text-ink antialiased">
        <noscript>
            <div style="padding: 24px; font-family: sans-serif; color: #0F172A;">
                RME-Nusantara membutuhkan JavaScript untuk menampilkan portal rekam medis.
            </div>
        </noscript>

        @inertia
    </body>
</html>
