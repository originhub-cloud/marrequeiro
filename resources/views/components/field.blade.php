{{-- Campo de formulário com label, dica e erro de validação acessíveis --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'options' => null, 'placeholder' => null, 'rows' => 4])
@php
    $id = $attributes->get('id', 'f_'.str_replace(['[', ']', '.'], '_', $name));
    $dotName = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $errors->has($dotName);
    $current = old($dotName, $value);
    $describedBy = trim(($hint ? $id.'_hint ' : '').($hasError ? $id.'_error' : ''));
    $inputClass = 'input'.($hasError ? ' input-error' : '');
@endphp
<div {{ $attributes->only('class')->merge(['class' => '']) }}>
    @if($type !== 'checkbox')
        <label for="{{ $id }}" class="label">{{ $label }} @if($required)<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
    @endif

    @if($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="{{ $inputClass }}" placeholder="{{ $placeholder }}" @required($required)
            @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($hasError) aria-invalid="true" @endif
            {{ $attributes->except(['class', 'id']) }}>{{ $current }}</textarea>
    @elseif($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" class="{{ $inputClass }}" @required($required)
            @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($hasError) aria-invalid="true" @endif
            {{ $attributes->except(['class', 'id']) }}>
            @if($placeholder !== false)<option value="">{{ $placeholder ?? 'Selecione…' }}</option>@endif
            @foreach($options ?? [] as $optValue => $optLabel)
                <option value="{{ $optValue }}" @selected((string) $current === (string) $optValue)>{{ $optLabel }}</option>
            @endforeach
        </select>
    @elseif($type === 'checkbox')
        <label for="{{ $id }}" class="flex cursor-pointer items-start gap-3">
            <input type="hidden" name="{{ $name }}" value="0">
            <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" class="checkbox mt-0.5" @checked($current)
                @if($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->except(['class', 'id']) }}>
            <span class="text-sm font-medium text-ink">{{ $label }}</span>
        </label>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : $current }}" class="{{ $inputClass }}" placeholder="{{ $placeholder }}" @required($required)
            @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($hasError) aria-invalid="true" @endif
            {{ $attributes->except(['class', 'id']) }}>
    @endif

    @if($hint)<p id="{{ $id }}_hint" class="hint">{{ $hint }}</p>@endif
    @error($dotName)<p id="{{ $id }}_error" class="error"><x-icon name="alert" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
</div>
