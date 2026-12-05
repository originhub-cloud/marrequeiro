<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1B3F94">
    <meta name="robots" content="noindex, nofollow">
    <title>Acesso · {{ config('voz.name') }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full">
    <div class="grid min-h-screen lg:grid-cols-2">
        <aside class="relative hidden overflow-hidden bg-gradient-to-br from-brand-700 to-brand-900 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="pointer-events-none absolute inset-0 opacity-[.12]" style="background-image: radial-gradient(circle at 1px 1px, #fff 1px, transparent 0); background-size: 22px 22px;" aria-hidden="true"></div>
            <a href="{{ route('home') }}" class="relative"><x-logo light /></a>
            <div class="relative">
                <h2 class="text-4xl font-extrabold leading-tight">Sua voz, nossa comunidade, nossas soluções.</h2>
                <p class="mt-4 max-w-md text-brand-50/85">Com sua conta você acompanha suas reclamações, apoia demandas da comunidade e acompanha as prioridades do Marrequeiro.</p>
            </div>
            <p class="relative text-xs text-brand-100/60">Seus dados pessoais nunca são exibidos publicamente.</p>
        </aside>
        <main class="flex flex-col items-center justify-center px-4 py-10 sm:px-8">
            <a href="{{ route('home') }}" class="mb-8 lg:hidden"><x-logo /></a>
            <div class="card w-full max-w-md p-6 sm:p-8">
                {{ $slot }}
            </div>
            <a href="{{ route('home') }}" class="mt-6 text-sm font-semibold text-muted hover:text-brand-700">← Voltar ao site</a>
        </main>
    </div>
</body>
</html>
