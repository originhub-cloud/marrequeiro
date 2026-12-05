<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Painel · {{ config('voz.name') }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="h-full">
@php
    $u = auth()->user();
    $sections = [
        'Visão geral' => [
            ['admin.dashboard', 'Dashboard', 'grid', 'admin.access'],
        ],
        'Demandas' => [
            ['admin.complaints.index', 'Reclamações', 'inbox', 'complaints.view'],
            ['admin.demands.index', 'Demandas coletivas', 'layers', 'demands.manage'],
            ['admin.community.index', 'Mural', 'megaphone', 'complaints.publish'],
            ['admin.results.index', 'Resultados alcançados', 'check-circle', 'complaints.publish'],
        ],
        'Encaminhamentos' => [
            ['admin.reports.index', 'Relatórios', 'file', 'reports.manage'],
            ['admin.forwardings.index', 'Encaminhamentos', 'send', 'forwardings.manage'],
            ['admin.accountability.index', 'Prestação de contas', 'file', 'reports.manage'],
            ['admin.responses.index', 'Central de respostas', 'message', 'responses.manage'],
            ['admin.recipients.index', 'Destinatários', 'building', 'recipients.manage'],
        ],
        'Comunicação' => [
            ['admin.news.index', 'Notícias', 'newspaper', 'news.manage'],
            ['admin.contact-messages.index', 'Mensagens de contato', 'mail', 'contact.view'],
        ],
        'Administração' => [
            ['admin.categories.index', 'Categorias', 'tag', 'categories.manage'],
            ['admin.users.index', 'Usuários', 'users', 'users.manage'],
            ['admin.roles.index', 'Perfis e permissões', 'shield', 'users.manage'],
            ['admin.settings.edit', 'Configurações', 'settings', 'settings.manage'],
            ['admin.audit.index', 'Auditoria', 'history', 'audit.view'],
        ],
    ];
    $unread = $u->unreadNotifications()->count();
@endphp
<div x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false" class="min-h-full">
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Pular para o conteúdo</a>

    {{-- Overlay mobile --}}
    <div x-cloak x-show="sidebar" x-transition.opacity class="fixed inset-0 z-40 bg-ink/40 lg:hidden" @click="sidebar = false"></div>

    <aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-brand-900 text-brand-100 transition-transform duration-200 lg:translate-x-0"
           :class="sidebar && 'translate-x-0'" aria-label="Menu administrativo">
        <div class="flex h-16 shrink-0 items-center justify-between px-5">
            <a href="{{ route('admin.dashboard') }}"><x-logo light /></a>
            <button type="button" class="rounded-lg p-2 text-brand-200 hover:bg-white/10 lg:hidden" @click="sidebar = false" aria-label="Fechar menu"><x-icon name="x" /></button>
        </div>
        <nav class="flex-1 overflow-y-auto px-3 pb-6">
            @foreach($sections as $label => $items)
                @php $visible = collect($items)->filter(fn ($i) => $u->can($i[3])); @endphp
                @if($visible->isNotEmpty())
                    <p class="mb-1 mt-5 px-3 text-[11px] font-bold uppercase tracking-wider text-brand-300/70">{{ $label }}</p>
                    @foreach($visible as [$route, $text, $icon])
                        @php $active = request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.').'.*') || request()->routeIs($route); @endphp
                        <a href="{{ route($route) }}" @if($active) aria-current="page" @endif
                           class="flex min-h-[40px] items-center gap-3 rounded-xl px-3 text-sm font-medium transition {{ $active ? 'bg-white/10 text-white' : 'text-brand-100/80 hover:bg-white/5 hover:text-white' }}">
                            <x-icon :name="$icon" class="h-[18px] w-[18px] {{ $active ? 'text-brand-300' : 'text-brand-300/70' }}" /> {{ $text }}
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-brand-100/80 hover:bg-white/5 hover:text-white"><x-icon name="external" class="h-4 w-4" /> Ver site público</a>
        </div>
    </aside>

    <div class="lg:pl-72">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-white/90 px-4 backdrop-blur sm:px-6">
            <button type="button" class="rounded-xl p-2.5 text-ink hover:bg-surface lg:hidden" @click="sidebar = true" aria-label="Abrir menu"><x-icon name="menu" /></button>
            @can('complaints.view')
                <form action="{{ route('admin.complaints.index') }}" method="GET" class="hidden flex-1 md:block" role="search">
                    <label for="q-global" class="sr-only">Buscar reclamação</label>
                    <div class="relative max-w-md">
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                        <input id="q-global" name="q" value="{{ request('q') }}" class="input min-h-[40px] pl-9" placeholder="Buscar por protocolo, título, rua…">
                    </div>
                </form>
            @endcan
            <div class="ml-auto flex items-center gap-2">
                <a href="{{ route('notifications.index') }}" class="relative flex h-10 w-10 items-center justify-center rounded-xl text-muted hover:bg-surface hover:text-ink" aria-label="Notificações{{ $unread ? " ({$unread} não lidas)" : '' }}">
                    <x-icon name="bell" />
                    @if($unread)<span class="absolute right-1.5 top-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
                </a>
                <div x-data="{ m: false }" class="relative" @click.outside="m = false">
                    <button type="button" @click="m = !m" :aria-expanded="m" class="flex items-center gap-2 rounded-xl p-1.5 pr-2 hover:bg-surface">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">{{ $u->initials() }}</span>
                        <span class="hidden text-left sm:block"><span class="block text-sm font-semibold leading-tight">{{ \Illuminate\Support\Str::limit($u->name, 22) }}</span><span class="block text-xs text-muted">{{ $u->role?->name }}</span></span>
                        <x-icon name="chevron-down" class="h-4 w-4 text-muted" />
                    </button>
                    <div x-cloak x-show="m" x-transition.origin.top.right class="absolute right-0 mt-2 w-52 rounded-2xl border border-line bg-white py-2 shadow-lift">
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-surface"><x-icon name="user" class="h-4 w-4" /> Meus dados</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50"><x-icon name="logout" class="h-4 w-4" /> Sair</button></form>
                    </div>
                </div>
            </div>
        </header>

        <main id="conteudo" tabindex="-1" class="px-4 py-6 sm:px-6 lg:px-8">
            <x-flash class="mb-6" />
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
