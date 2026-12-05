<x-guest-layout>
    <h1 class="text-2xl font-extrabold">Criar conta de morador</h1>
    <p class="mt-1 text-sm text-muted">Gratuito. Seus dados nunca são exibidos publicamente.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5" data-loading>
        @csrf
        <div>
            <x-input-label for="name" value="Nome completo" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" maxlength="255" />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>
        <div>
            <x-input-label for="email" value="E-mail" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>
        <div>
            <x-input-label for="phone" value="Telefone / WhatsApp (opcional)" />
            <x-text-input id="phone" type="tel" name="phone" :value="old('phone')" autocomplete="tel" maxlength="30" />
            <x-input-error :messages="$errors->get('phone')" class="mt-1.5" />
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="password" value="Senha" />
                <x-text-input id="password" type="password" name="password" required autocomplete="new-password" aria-describedby="pw-hint" />
                <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
            </div>
            <div>
                <x-input-label for="password_confirmation" value="Confirmar senha" />
                <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            </div>
        </div>
        <p id="pw-hint" class="hint -mt-3">Mínimo de 8 caracteres, com letras e números.</p>
        <label class="flex items-start gap-3">
            <input type="checkbox" name="terms" value="1" class="checkbox mt-0.5" @checked(old('terms')) required>
            <span class="text-sm text-muted">Li e concordo com os <a href="{{ route('pages.terms') }}" target="_blank" class="font-semibold text-brand-600 underline">Termos de Uso</a> e a <a href="{{ route('pages.privacy') }}" target="_blank" class="font-semibold text-brand-600 underline">Política de Privacidade</a>.</span>
        </label>
        <x-input-error :messages="$errors->get('terms')" />
        <x-primary-button class="w-full">Criar conta</x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">Já tem conta? <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline">Entrar</a></p>
</x-guest-layout>
