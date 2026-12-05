@props(['tone' => 'gray', 'dot' => true])
@php
    $tones = [
        'gray' => 'bg-gray-100 text-gray-700 ring-gray-200',
        'blue' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'indigo' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'yellow' => 'bg-yellow-50 text-yellow-800 ring-yellow-300',
        'green' => 'bg-leaf-50 text-leaf-700 ring-leaf-100',
        'red' => 'bg-red-50 text-red-700 ring-red-200',
        'purple' => 'bg-violet-50 text-violet-700 ring-violet-200',
    ];
    $dots = ['gray' => 'bg-gray-400', 'blue' => 'bg-sky-500', 'indigo' => 'bg-indigo-500', 'amber' => 'bg-amber-500', 'yellow' => 'bg-yellow-500', 'green' => 'bg-leaf-500', 'red' => 'bg-red-500', 'purple' => 'bg-violet-500'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset '.($tones[$tone] ?? $tones['gray'])]) }}>
    @if($dot)<span class="h-1.5 w-1.5 rounded-full {{ $dots[$tone] ?? $dots['gray'] }}" aria-hidden="true"></span>@endif
    {{ $slot }}
</span>
