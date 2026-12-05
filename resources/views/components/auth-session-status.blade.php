@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-xl bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800']) }} role="status">
        {{ $status }}
    </div>
@endif
