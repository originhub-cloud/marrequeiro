@extends('layouts.admin', ['title' => $category->exists ? 'Editar categoria' : 'Nova categoria'])

@section('content')
<x-admin.header :title="$category->exists ? $category->name : 'Nova categoria'" :back="route('admin.categories.index')" />

<div class="grid gap-6 xl:grid-cols-3">
    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="card space-y-5 p-6 xl:col-span-2" data-loading
          x-data="{ icon: @js(old('icon', $category->icon)), color: @js(old('color', $category->color)) }">
        @csrf
        @if($category->exists) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field class="sm:col-span-2" name="name" label="Nome" :value="$category->name" required maxlength="120" />
            <x-field class="sm:col-span-2" name="description" label="Descrição" type="textarea" rows="2" :value="$category->description" maxlength="500" hint="Ajuda o morador a escolher a categoria certa." />
            <div>
                <label for="f_icon" class="label">Ícone <span class="text-red-600" aria-hidden="true">*</span></label>
                <div class="flex items-center gap-2">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-white" :style="'background-color:' + color">
                        @foreach($icons as $name)<span x-show="icon === @js($name)" @if($name !== $category->icon) x-cloak @endif><x-icon :name="$name" class="h-5 w-5" /></span>@endforeach
                    </span>
                    <select id="f_icon" name="icon" x-model="icon" class="input" required>@foreach($icons as $name)<option value="{{ $name }}">{{ $name }}</option>@endforeach</select>
                </div>
                @error('icon')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="f_color" class="label">Cor <span class="text-red-600" aria-hidden="true">*</span></label>
                <div class="flex items-center gap-2">
                    <input type="color" x-model="color" class="h-11 w-14 cursor-pointer rounded-xl border border-line bg-white p-1" aria-label="Selecionar cor">
                    <input id="f_color" name="color" x-model="color" class="input font-mono" maxlength="7" pattern="#[0-9A-Fa-f]{6}" required>
                </div>
                @error('color')<p class="error">{{ $message }}</p>@enderror
            </div>
            <x-field name="sort_order" label="Ordem de exibição" type="number" min="0" max="9999" :value="$category->sort_order" />
        </div>
        <div class="space-y-3 rounded-xl bg-surface p-4">
            <x-field name="is_active" type="checkbox" label="Ativa (aparece no formulário de reclamação)" :value="$category->is_active" />
            <x-field name="is_sensitive" type="checkbox" label="Categoria sensível (violência, ameaças, conflitos)" :value="$category->is_sensitive" />
            <p class="hint">Reclamações sensíveis só são vistas por quem tem a permissão específica, não vão ao mural nem ao mapa automaticamente e ficam fora dos relatórios gerais.</p>
        </div>
        <button class="btn-primary">{{ $category->exists ? 'Salvar categoria' : 'Criar categoria' }}</button>
    </form>

    @if($category->exists)
        <section class="card h-fit p-5">
            <h2 class="font-bold">Subcategorias</h2>
            <ul class="mt-3 space-y-2">
                @forelse($category->subcategories as $sub)
                    <li class="rounded-xl border border-line p-2" x-data="{ edit: false }">
                        <div x-show="!edit" class="flex items-center justify-between gap-2 text-sm">
                            <span class="{{ $sub->is_active ? '' : 'text-muted line-through' }}">{{ $sub->name }}</span>
                            <span class="flex shrink-0 gap-1">
                                <button type="button" @click="edit = true" class="btn-ghost btn-sm" aria-label="Editar {{ $sub->name }}"><x-icon name="edit" class="h-4 w-4" /></button>
                                <x-admin.delete-button :action="route('admin.categories.subcategories.destroy', $sub)" label="" confirm="Excluir esta subcategoria?" />
                            </span>
                        </div>
                        <form x-show="edit" x-cloak method="POST" action="{{ route('admin.categories.subcategories.update', $sub) }}" class="space-y-2">
                            @csrf @method('PUT')
                            <input name="name" value="{{ $sub->name }}" class="input" required maxlength="120" aria-label="Nome da subcategoria">
                            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="checkbox" @checked($sub->is_active)> Ativa</label>
                            <div class="flex gap-2"><button class="btn-primary btn-sm">Salvar</button><button type="button" class="btn-ghost btn-sm" @click="edit = false">Cancelar</button></div>
                        </form>
                    </li>
                @empty
                    <li class="text-sm text-muted">Nenhuma subcategoria.</li>
                @endforelse
            </ul>
            <form method="POST" action="{{ route('admin.categories.subcategories.store', $category) }}" class="mt-4 flex gap-2">
                @csrf
                <input name="name" class="input" placeholder="Nova subcategoria" required maxlength="120" aria-label="Nova subcategoria">
                <button class="btn-secondary shrink-0"><x-icon name="plus" class="h-4 w-4" /> Adicionar</button>
            </form>
        </section>
    @endif
</div>
@endsection
