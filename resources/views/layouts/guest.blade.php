<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#101c2e">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ?? config('app.name') }} · SPK Cabang Dealer</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="spk-auth antialiased">
        <div class="spk-auth-layout">
            <aside class="spk-auth-panel">
                <x-spk-brand />
                <div class="spk-auth-pitch">
                    <p class="spk-kicker">Evaluasi kinerja cabang</p>
                    <h2>Temukan cabang<br>terbaik dealer.</h2>
                    <p>Bandingkan kinerja cabang dengan metode SAW dan TOPSIS.</p>
                </div>
                <div class="spk-route-art" aria-hidden="true"></div>
            </aside>

            <main class="spk-auth-main">
                <x-spk-brand class="spk-mobile-brand" />
                <div class="spk-auth-form">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
