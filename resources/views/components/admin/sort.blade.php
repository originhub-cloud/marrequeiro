@props(['field', 'label', 'sort', 'dir'])
@php
    $active = $sort === $field;
    $next = $active && $dir === 'asc' ? 'desc' : 'asc';
@endphp
<a href="{{ request()->fullUrlWithQuery(['ordem' => $field, 'dir' => $next, 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-ink {{ $active ? 'text-ink' : '' }}"
   @if($active) aria-sort="{{ $dir === 'asc' ? 'ascending' : 'descending' }}" @endif>
    {{ $label }}
    <span aria-hidden="true" class="text-[10px]">{{ $active ? ($dir === 'asc' ? '▲' : '▼') : '↕' }}</span>
</a>
