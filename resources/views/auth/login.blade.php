<x-guest-layout>
    <h1 class="text-2xl font-extrabold">Entrar</h1>
    <p class="mt-1 text-sm text-muted">Acesse sua conta para acompanhar reclamações, apoiar demandas e votar.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5" data-loading>
        @csrf
        <div>
            <x-input-label for="email" value="E-mail" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>
        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Senha" />
                @if (Route::has('password.request'))
                    <a class="mb-1.5 text-xs font-semibold text-brand-600 hover:underline" href="{{ route('password.request') }}">Esqueceu a senha?</a>
                @endif
            </div>
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>
        <label for="remember_me" class="flex items-center gap-2">
            <input id="remember_me" type="checkbox" class="checkbox" name="remember">
            <span class="text-sm text-muted">Manter conectado</span>
        </label>
        <x-primary-button class="w-full">Entrar</x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">Ainda não tem conta? <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:underline">Cadastre-se</a></p>
    <p class="mt-2 text-center text-xs text-muted">Não é preciso ter conta para registrar reclamações.</p>
</x-guest-layout>
