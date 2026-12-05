@php $s = $siteSettings ?? \App\Models\Setting::allCached(); @endphp
<footer class="mt-12 bg-brand-900 text-brand-100 sm:mt-16">
    <x-flag-stripe />
    <div class="container-page grid grid-cols-2 gap-x-6 gap-y-8 py-10 sm:py-14 lg:grid-cols-4">
        <div class="col-span-2 lg:col-span-1">
            <x-logo light />
            <p class="mt-4 text-sm leading-relaxed text-brand-100/80">{{ config('voz.slogan') }}</p>
            <p class="mt-3 text-xs leading-relaxed text-brand-100/60">Plataforma independente de participação comunitária, fiscalização cidadã e encaminhamento de demandas públicas.</p>
        </div>

        <nav aria-label="Participe">
            <h2 class="text-sm font-bold uppercase tracking-wider text-white">Participe</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                <li><a class="hover:text-white" href="{{ route('complaints.create') }}">Fazer uma reclamação</a></li>
                <li><a class="hover:text-white" href="{{ route('pages.how') }}">Como funciona</a></li>
                <li><a class="hover:text-white" href="{{ route('tracking.index') }}">Acompanhar reclamação</a></li>
                <li><a class="hover:text-white" href="{{ route('community.index') }}">Mural da comunidade</a></li>
                <li><a class="hover:text-white" href="{{ route('accountability.index') }}">Prestação de contas</a></li>
            </ul>
        </nav>

        <nav aria-label="Institucional">
            <h2 class="text-sm font-bold uppercase tracking-wider text-white">Institucional</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                <li><a class="hover:text-white" href="{{ route('pages.about') }}">Sobre o projeto</a></li>
                <li><a class="hover:text-white" href="{{ route('results.index') }}">Resultados e conquistas</a></li>
                <li><a class="hover:text-white" href="{{ route('news.index') }}">Notícias e atualizações</a></li>
                <li><a class="hover:text-white" href="{{ route('pages.privacy') }}">Política de privacidade</a></li>
                <li><a class="hover:text-white" href="{{ route('pages.terms') }}">Termos de uso</a></li>
            </ul>
        </nav>

        <div class="col-span-2 lg:col-span-1">
            <h2 class="text-sm font-bold uppercase tracking-wider text-white">Contato</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @if(!empty($s['contact_email']))
                    <li class="flex items-center gap-2"><x-icon name="mail" class="h-4 w-4 shrink-0 text-gold-300" /><a class="hover:text-white" href="mailto:{{ $s['contact_email'] }}">{{ $s['contact_email'] }}</a></li>
                @endif
                @if(!empty($s['contact_phone']))
                    <li class="flex items-center gap-2"><x-icon name="phone" class="h-4 w-4 shrink-0 text-gold-300" />{{ $s['contact_phone'] }}</li>
                @endif
                @if(!empty($s['instagram_url']))
                    <li class="flex items-center gap-2"><x-icon name="instagram" class="h-4 w-4 shrink-0 text-gold-300" /><a class="hover:text-white" href="{{ $s['instagram_url'] }}" target="_blank" rel="noopener noreferrer">Instagram</a></li>
                @endif
                <li><a class="btn mt-1 border border-white/20 bg-white/5 text-white hover:bg-white/10" href="{{ route('pages.contact') }}"><x-icon name="message" class="h-4 w-4" /> Fale conosco</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="container-page flex flex-col items-center justify-between gap-2 py-5 text-xs text-brand-100/60 sm:flex-row">
            <p>&copy; {{ date('Y') }} {{ config('voz.name') }}. Feito pela comunidade, para a comunidade.</p>
            <p>Seus dados pessoais nunca são exibidos publicamente.</p>
            <p>Desenvolvido por <a class="font-semibold text-brand-100/90 underline-offset-2 hover:text-white hover:underline" href="https://originhub.com.br" target="_blank" rel="noopener">Origin Hub</a></p>
        </div>
    </div>
</footer>
