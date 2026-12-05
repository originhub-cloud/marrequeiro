<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1B3F94">
    <meta name="format-detection" content="telephone=no">
    @php
        $siteName = config('voz.name');
        $pageTitle = isset($title) && $title !== 'Início' ? $title : null;
        $seoTitle = $pageTitle ? $pageTitle.' · '.$siteName : $siteName.' · '.config('voz.slogan');
        $ogTitle = $pageTitle ?? $siteName;
        $seoDescription = \Illuminate\Support\Str::limit(strip_tags($description ?? 'Plataforma comunitária do P.A. Marrequeiro: registre reclamações, acompanhe protocolos, veja os resultados e a prestação de contas, e ajude a transformar a comunidade.'), 160);
        $seoImage = isset($ogImage) && $ogImage ? url($ogImage) : asset('images/bandeira.jpg');
        // Canônico: sem parâmetros de filtro; mantém só a página da paginação
        $seoCanonical = url()->current().(request()->integer('page') > 1 ? '?page='.request()->integer('page') : '');
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="robots" content="{{ ! empty($noindex) ? 'noindex, nofollow' : 'index, follow, max-image-preview:large' }}">
    <link rel="canonical" href="{{ $seoCanonical }}">
    {{-- Pré-visualização ao compartilhar (WhatsApp, Facebook, X, LinkedIn) --}}
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoCanonical }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:alt" content="{{ isset($ogImage) && $ogImage ? $ogTitle : 'Bandeira do P.A. Marrequeiro' }}">
    @unless(isset($ogImage) && $ogImage)
        <meta property="og:image:width" content="1600">
        <meta property="og:image:height" content="900">
    @endunless
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => url('/').'#organizacao', 'name' => $siteName, 'slogan' => config('voz.slogan'), 'url' => url('/'), 'logo' => asset('images/brasao-lg.png')],
            ['@type' => 'WebSite', '@id' => url('/').'#site', 'name' => $siteName, 'url' => url('/'), 'inLanguage' => 'pt-BR', 'publisher' => ['@id' => url('/').'#organizacao']],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-full flex-col" x-data="{ menu: false }" @keydown.escape.window="menu = false" :class="menu && 'overflow-hidden xl:overflow-auto'">
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-lift">Pular para o conteúdo</a>

    @php
        $nav = [
            ['home', 'Início', 'home'],
            ['pages.how', 'Como funciona', 'list'],
            ['community.index', 'Mural', 'megaphone'],
            ['results.index', 'Resultados', 'check-circle'],
            ['accountability.index', 'Prestação de contas', 'file'],
            ['news.index', 'Notícias', 'newspaper'],
        ];
        $isActive = fn (string $route) => request()->routeIs($route) || request()->routeIs(str_replace('.index', '.*', $route));
        $unread = auth()->check() ? auth()->user()->unreadNotifications()->count() : 0;
    @endphp

    <header class="sticky top-0 z-40 border-b border-line/80 bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/80">
        <div class="container-page flex h-16 items-center justify-between gap-3 lg:h-[72px]">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="{{ config('voz.name') }}, página inicial">
                <x-logo />
            </a>

            <nav class="hidden items-center gap-0.5 xl:flex" aria-label="Navegação principal">
                @foreach($nav as [$route, $label])
                    <a href="{{ route($route) }}" @if($isActive($route)) aria-current="page" @endif
                       class="rounded-lg px-3 py-2 text-sm font-semibold transition {{ $isActive($route) ? 'bg-brand-50 text-brand-700' : 'text-muted hover:bg-surface hover:text-ink' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-1.5">
                <a href="{{ route('complaints.create') }}" class="btn-green hidden lg:inline-flex"><x-icon name="plus" class="h-4 w-4" /> Fazer reclamação</a>

                @auth
                    <a href="{{ route('notifications.index') }}" class="relative flex h-11 w-11 items-center justify-center rounded-xl text-muted hover:bg-surface hover:text-ink" aria-label="Notificações{{ $unread ? " ({$unread} não lidas)" : '' }}">
                        <x-icon name="bell" />
                        @if($unread)<span class="absolute right-2 top-2 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
                    </a>
                    <div x-data="{ m: false }" class="relative hidden xl:block" @click.outside="m = false">
                        <button type="button" @click="m = !m" :aria-expanded="m" aria-haspopup="true" class="flex h-11 items-center gap-2 rounded-xl px-2 hover:bg-surface">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">{{ auth()->user()->initials() }}</span>
                            <x-icon name="chevron-down" class="h-4 w-4 text-muted" />
                            <span class="sr-only">Menu da conta</span>
                        </button>
                        <div x-cloak x-show="m" x-transition.origin.top.right class="absolute right-0 mt-2 w-60 overflow-hidden rounded-2xl border border-line bg-white py-2 shadow-lift">
                            <p class="truncate px-4 pb-2 text-xs text-muted">{{ auth()->user()->name }}</p>
                            @can('admin.access')
                                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-4 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50"><x-icon name="grid" class="h-4 w-4" /> Painel administrativo</a>
                            @endcan
                            <a href="{{ route('my-complaints.index') }}" class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-surface"><x-icon name="inbox" class="h-4 w-4" /> Minhas reclamações</a>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-surface"><x-icon name="user" class="h-4 w-4" /> Meus dados</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50"><x-icon name="logout" class="h-4 w-4" /> Sair</button>
                            </form>
                        </div>
                    </div>
                @endauth

                <button type="button" @click="menu = !menu" class="hidden h-11 w-11 items-center justify-center rounded-xl text-ink hover:bg-surface lg:flex xl:hidden" :aria-expanded="menu" aria-controls="menu-mobile">
                    <x-icon name="menu" x-show="!menu" /><x-icon name="x" x-show="menu" x-cloak />
                    <span class="sr-only">Abrir menu</span>
                </button>
            </div>
        </div>
    </header>

    {{-- Menu completo (celular/tablet): painel em tela cheia --}}
    <div id="menu-mobile" x-cloak x-show="menu" x-transition.opacity class="fixed inset-x-0 bottom-0 top-16 z-30 overflow-y-auto overscroll-contain bg-white pb-28 lg:top-[72px] xl:hidden" role="dialog" aria-modal="true" aria-label="Menu">
        <nav class="container-page grid gap-1 py-4" aria-label="Navegação móvel">
            @auth
                <p class="mb-2 truncate px-3 text-sm text-muted">Olá, <strong class="text-ink">{{ auth()->user()->name }}</strong></p>
            @endauth
            @foreach($nav as [$route, $label, $icon])
                <a href="{{ route($route) }}" class="flex min-h-[48px] items-center gap-3 rounded-xl px-3 text-[15px] font-semibold {{ $isActive($route) ? 'bg-brand-50 text-brand-700' : 'text-ink hover:bg-surface' }}">
                    <x-icon :name="$icon" class="h-5 w-5 text-brand-500" /> {{ $label }}
                </a>
            @endforeach
            <a href="{{ route('pages.categories') }}" class="flex min-h-[48px] items-center gap-3 rounded-xl px-3 text-[15px] font-semibold {{ request()->routeIs('pages.categories') ? 'bg-brand-50 text-brand-700' : 'text-ink hover:bg-surface' }}"><x-icon name="tag" class="h-5 w-5 text-brand-500" /> Assuntos</a>
            <a href="{{ route('pages.about') }}" class="flex min-h-[48px] items-center gap-3 rounded-xl px-3 text-[15px] font-semibold text-ink hover:bg-surface"><x-icon name="info" class="h-5 w-5 text-brand-500" /> Sobre</a>
            <a href="{{ route('pages.contact') }}" class="flex min-h-[48px] items-center gap-3 rounded-xl px-3 text-[15px] font-semibold text-ink hover:bg-surface"><x-icon name="mail" class="h-5 w-5 text-brand-500" /> Contato</a>
            <div class="my-2 border-t border-line"></div>
            @auth
                @can('admin.access')
                    <a href="{{ route('admin.dashboard') }}" class="flex min-h-[48px] items-center gap-3 rounded-xl px-3 text-[15px] font-semibold text-brand-700 hover:bg-brand-50"><x-icon name="grid" class="h-5 w-5" /> Painel administrativo</a>
                @endcan
                <a href="{{ route('my-complaints.index') }}" class="flex min-h-[48px] items-center gap-3 rounded-xl px-3 text-[15px] font-semibold hover:bg-surface"><x-icon name="inbox" class="h-5 w-5 text-brand-500" /> Minhas reclamações</a>
                <a href="{{ route('profile.edit') }}" class="flex min-h-[48px] items-center gap-3 rounded-xl px-3 text-[15px] font-semibold hover:bg-surface"><x-icon name="user" class="h-5 w-5 text-brand-500" /> Meus dados</a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="flex min-h-[48px] w-full items-center gap-3 rounded-xl px-3 text-left text-[15px] font-semibold text-red-600 hover:bg-red-50"><x-icon name="logout" class="h-5 w-5" /> Sair</button>
                </form>
            @endauth
        </nav>
    </div>

    <main id="conteudo" class="flex-1" tabindex="-1">
        @hasSection('hero')
            @yield('hero')
        @endif
        @if(! isset($noFlash))
            <div class="container-page {{ session()->hasAny(['success', 'error', 'warning', 'info']) ? 'pt-6' : '' }}">
                <x-flash :show-errors="false" />
            </div>
        @endif
        @yield('content')
    </main>

    <x-site-footer />

    {{-- Barra de navegação inferior (celular): ações principais ao alcance do polegar --}}
    @php
        $tabs = [
            ['home', 'Início', 'home', fn () => request()->routeIs('home')],
            ['tracking.index', 'Acompanhar', 'search', fn () => request()->routeIs('tracking.*')],
            ['complaints.create', 'Reclamar', 'plus', fn () => request()->routeIs('complaints.*')],
            ['community.index', 'Mural', 'megaphone', fn () => request()->routeIs('community.*')],
        ];
    @endphp
    <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Atalhos">
        <div class="mx-auto grid h-16 max-w-md grid-cols-5">
            @foreach($tabs as [$route, $label, $icon, $active])
                @if($route === 'complaints.create')
                    <a href="{{ route($route) }}" class="flex flex-col items-center justify-center" @if($active()) aria-current="page" @endif>
                        <span class="-mt-6 flex h-14 w-14 items-center justify-center rounded-full bg-leaf-500 text-white shadow-lift ring-4 ring-white"><x-icon name="plus" class="h-7 w-7" stroke="2.2" /></span>
                        <span class="mt-0.5 text-[11px] font-bold text-leaf-700">{{ $label }}</span>
                    </a>
                @else
                    <a href="{{ route($route) }}" class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold {{ $active() ? 'text-brand-700' : 'text-muted' }}" @if($active()) aria-current="page" @endif>
                        <x-icon :name="$icon" class="h-6 w-6" /> {{ $label }}
                    </a>
                @endif
            @endforeach
            <button type="button" @click="menu = !menu" class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold" :class="menu ? 'text-brand-700' : 'text-muted'" :aria-expanded="menu" aria-controls="menu-mobile">
                <x-icon name="menu" class="h-6 w-6" x-show="!menu" /><x-icon name="x" class="h-6 w-6" x-show="menu" x-cloak /> Menu
            </button>
        </div>
    </nav>
    {{-- Espaço para a barra inferior não cobrir o rodapé --}}
    <div class="h-[calc(4rem+env(safe-area-inset-bottom))] lg:hidden" aria-hidden="true"></div>

    @stack('scripts')
</body>
</html>
