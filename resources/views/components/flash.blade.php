@php
    $messages = collect([
        'success' => session('success'),
        'error' => session('error'),
        'warning' => session('warning'),
        'info' => session('info'),
    ])->filter();
    $styles = [
        'success' => ['bg-brand-50 border-brand-200 text-brand-800', 'check-circle'],
        'error' => ['bg-red-50 border-red-200 text-red-800', 'alert'],
        'warning' => ['bg-amber-50 border-amber-200 text-amber-900', 'alert'],
        'info' => ['bg-sky-50 border-sky-200 text-sky-800', 'info'],
    ];
@endphp
@if($messages->isNotEmpty() || $errors->any())
    <div {{ $attributes->merge(['class' => 'space-y-3']) }}>
        @foreach($messages as $type => $message)
            <div x-data="{ show: true }" x-show="show" x-transition.opacity role="{{ $type === 'error' ? 'alert' : 'status' }}"
                 class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm animate-fade-up {{ $styles[$type][0] }}">
                <x-icon :name="$styles[$type][1]" class="mt-0.5 h-5 w-5 shrink-0" />
                <p class="flex-1 font-medium">{{ $message }}</p>
                <button type="button" @click="show = false" class="-m-1 rounded-lg p-1 opacity-70 hover:opacity-100" aria-label="Fechar mensagem">
                    <x-icon name="x" class="h-4 w-4" />
                </button>
            </div>
        @endforeach
        @if($errors->any() && ($showErrors ?? true))
            <div role="alert" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                <div>
                    <p class="font-semibold">Verifique as informações:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
@endif
