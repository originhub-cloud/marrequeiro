@extends('layouts.admin', ['title' => $news->exists ? 'Editar notícia' : 'Nova notícia'])

@push('head') @vite('resources/js/editor.js') @endpush

@section('content')
<x-admin.header :title="$news->exists ? 'Editar notícia' : 'Nova notícia'" :back="route('admin.news.index')">
    @if($news->exists && $news->isPublished())
        <a href="{{ route('news.show', $news) }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="external" class="h-4 w-4" /> Ver no site</a>
    @endif
</x-admin.header>

<form method="POST" action="{{ $news->exists ? route('admin.news.update', $news) : route('admin.news.store') }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-3" data-loading>
    @csrf
    @if($news->exists) @method('PUT') @endif
    <div class="card space-y-5 p-6 xl:col-span-2">
        <x-field name="title" label="Título" :value="$news->title" required maxlength="255" />
        <x-field name="summary" label="Resumo" type="textarea" rows="2" :value="$news->summary" required maxlength="500" hint="Aparece na listagem e no compartilhamento. Até 500 caracteres." />
        <div>
            <label for="content_editor" class="label">Conteúdo <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="content" type="hidden" name="content" value="{{ old('content', $news->content) }}">
            <trix-editor id="content_editor" input="content" class="trix-content input min-h-[320px] bg-white"></trix-editor>
            <p class="hint">Formatação básica e links. Por segurança, o conteúdo é filtrado ao salvar.</p>
            @error('content')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="space-y-6">
        <section class="card space-y-4 p-5">
            <h2 class="font-bold">Publicação</h2>
            <x-field name="status" label="Situação" type="select" :options="['draft' => 'Rascunho', 'published' => 'Publicada']" :value="$news->status" :placeholder="false" required />
            <x-field name="published_at" label="Data de publicação" type="datetime-local" :value="$news->published_at?->format('Y-m-d\TH:i')" hint="Vazio = agora. Uma data futura agenda a publicação." />
        </section>
        <section class="card space-y-3 p-5">
            <h2 class="font-bold">Imagem de capa</h2>
            @if($news->coverUrl())
                <img src="{{ $news->coverUrl() }}" alt="Capa atual" class="aspect-video w-full rounded-xl object-cover">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_cover" value="1" class="checkbox"> Remover capa</label>
            @endif
            <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="input py-2" aria-label="Imagem de capa">
            <p class="hint">JPG, PNG ou WEBP. Metadados (como localização GPS) são removidos.</p>
            @error('cover')<p class="error">{{ $message }}</p>@enderror
            @error('image')<p class="error">{{ $message }}</p>@enderror
        </section>
        <button class="btn-primary w-full">{{ $news->exists ? 'Salvar alterações' : 'Salvar notícia' }}</button>
    </div>
</form>
@endsection
