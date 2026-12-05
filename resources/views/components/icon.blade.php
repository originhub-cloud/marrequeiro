@props(['name', 'class' => 'h-5 w-5', 'stroke' => '1.8'])
<svg {{ $attributes->merge(['class' => $class]) }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! \App\Support\Icons::svg($name) !!}</svg>
