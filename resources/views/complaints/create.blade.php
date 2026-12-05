@extends('layouts.public', ['title' => 'Fazer uma reclamação', 'description' => 'Registre uma reclamação sobre problemas do Marrequeiro em poucos minutos, de forma anônima ou identificada. Você recebe um protocolo para acompanhar.'])

@section('hero')
<x-page-hero eyebrow="Nova reclamação" icon="edit" title="Registre sua reclamação" description="Conte o que está acontecendo. Leva poucos minutos." />
@endsection

@section('content')
@php
    $formConfig = [
        'preselectedCategory' => $preselected,
        'uploadRules' => $uploadRules,
        'maxFiles' => config('voz.uploads.max_files'),
        'submitUrl' => route('complaints.store'),
        'loggedIn' => auth()->check(),
        'userName' => auth()->user()?->name,
    ];
    $fileIcons = collect(['image', 'video', 'mic', 'file'])->mapWithKeys(fn ($i) => [$i => \App\Support\Icons::svg($i)]);
@endphp

<div class="container-page pb-6 pt-5 sm:pt-8">
    <form x-data="complaintForm(@js($formConfig))" @submit.prevent="submit()" novalidate class="mx-auto max-w-2xl scroll-mt-24 space-y-4">

        <div x-show="errors.general" x-cloak role="alert" class="flex gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800">
            <x-icon name="alert" class="h-5 w-5 shrink-0" /><span x-text="err('general')"></span>
        </div>

        {{-- Assunto (opcional) --}}
        @if($categories->isNotEmpty())
        <fieldset class="card p-4 sm:p-6">
            <legend class="sr-only">Assunto</legend>
            <p class="label">Assunto <span class="font-normal text-muted">(opcional)</span></p>
            <div class="flex flex-wrap gap-2">
                @foreach($categories as $cat)
                    <label class="inline-flex min-h-[44px] cursor-pointer select-none items-center gap-2 rounded-full border px-3.5 text-sm font-semibold transition"
                           :class="form.complaint_category_id === '{{ $cat->id }}' ? 'border-brand-500 bg-brand-50 text-brand-800 ring-1 ring-brand-500' : 'border-line bg-white text-ink hover:border-brand-300'">
                        <input type="radio" name="complaint_category_id" value="{{ $cat->id }}" class="sr-only" x-model="form.complaint_category_id"
                               @click="if (form.complaint_category_id === '{{ $cat->id }}') { $event.preventDefault(); form.complaint_category_id = ''; }">
                        <x-icon :name="$cat->icon" class="h-4 w-4" style="color: {{ $cat->color }}" /> {{ $cat->name }}
                    </label>
                @endforeach
            </div>
            <p class="hint">Toque de novo para desmarcar. Se não souber, pode deixar em branco.</p>
            @php $sensitiveIds = $categories->where('is_sensitive', true)->pluck('id')->map(fn ($id) => (string) $id)->values(); @endphp
            <p x-show="@js($sensitiveIds).includes(form.complaint_category_id)" x-cloak class="mt-3 flex gap-2 rounded-xl bg-gold-50 p-3 text-xs text-gold-700">
                <x-icon name="lock" class="h-4 w-4 shrink-0" /> Reclamações deste assunto têm acesso restrito na equipe e nunca são publicadas sem revisão cuidadosa. Em caso de emergência, ligue 190.
            </p>
            <p class="error" x-show="err('complaint_category_id')" x-text="err('complaint_category_id')"></p>
        </fieldset>
        @endif

        {{-- O problema --}}
        <section class="card space-y-5 p-4 sm:p-6" aria-labelledby="h-problema">
            <h2 id="h-problema" class="sr-only">O problema</h2>
            <div>
                <label for="title" class="label">Título <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="title" type="text" x-model="form.title" maxlength="160" class="input" :class="err('title') && 'input-error'" :aria-invalid="!!err('title')" aria-describedby="title_err" placeholder="Ex.: Poste apagado perto da escola" enterkeyhint="next" autocomplete="off">
                <p id="title_err" class="error" x-show="err('title')" x-text="err('title')"></p>
            </div>

            <div>
                <label for="description" class="label">Descrição <span class="text-red-600" aria-hidden="true">*</span></label>
                <textarea id="description" rows="5" x-model="form.description" maxlength="5000" class="input" :class="err('description') && 'input-error'" :aria-invalid="!!err('description')" aria-describedby="desc_hint desc_err" placeholder="O que está acontecendo? Desde quando? Quem é afetado?"></textarea>
                <div class="mt-1 flex justify-between gap-3">
                    <p id="desc_hint" class="hint">Descreva fatos. Evite citar nomes ou acusar pessoas.</p>
                    <p class="hint shrink-0" x-text="`${form.description.length}/5000`"></p>
                </div>
                <p id="desc_err" class="error" x-show="err('description')" x-text="err('description')"></p>
            </div>

            <fieldset>
                <legend class="label">Com que frequência acontece?</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach(\App\Enums\Frequency::cases() as $f)
                        <label class="flex min-h-[48px] cursor-pointer items-center justify-center rounded-xl border px-2 text-center text-sm font-semibold transition"
                               :class="form.frequency === '{{ $f->value }}' ? 'border-brand-500 bg-brand-50 text-brand-800 ring-1 ring-brand-500' : 'border-line bg-white'">
                            <input type="radio" class="sr-only" value="{{ $f->value }}" x-model="form.frequency"> {{ $f->label() }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            {{-- Fotos / arquivos (opcional) --}}
            <div>
                <p class="label">Fotos, vídeos ou áudios <span class="font-normal text-muted">(opcional)</span></p>
                <label class="flex min-h-[52px] cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-line bg-surface px-4 text-sm font-semibold text-brand-700 transition hover:border-brand-300 hover:bg-brand-50">
                    <x-icon name="paperclip" class="h-5 w-5" /> Adicionar arquivo
                    <input x-ref="fileInput" type="file" multiple class="sr-only" accept="{{ $accept }}" @change="addFiles($event.target.files)">
                </label>
                <p class="hint">Até {{ config('voz.uploads.max_files') }} arquivos. Ficam guardados de forma privada.</p>
                <p class="error" x-show="fileError" x-text="fileError" role="alert"></p>
                <p class="error" x-show="err('attachments')" x-text="err('attachments')"></p>
                <ul class="mt-3 grid gap-2" x-show="files.length" x-cloak aria-label="Arquivos selecionados">
                    <template x-for="f in files" :key="f.id">
                        <li class="flex items-center gap-3 rounded-xl border border-line bg-white p-2">
                            <template x-if="f.preview"><img :src="f.preview" alt="" class="h-12 w-12 shrink-0 rounded-lg object-cover"></template>
                            <template x-if="!f.preview">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" x-html="@js($fileIcons)[{video:'video',audio:'mic',document:'file',image:'image'}[f.type]]"></svg>
                                </span>
                            </template>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold" x-text="f.name"></span>
                                <span class="block text-xs text-muted" x-text="`${typeLabel(f.type)} · ${formatSize(f.size)}`"></span>
                            </span>
                            <button type="button" @click="removeFile(f.id)" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-muted hover:bg-red-50 hover:text-red-600" :aria-label="`Remover ${f.name}`">
                                <x-icon name="trash" class="h-5 w-5" />
                            </button>
                        </li>
                    </template>
                </ul>
            </div>
        </section>

        {{-- Identificação --}}
        <fieldset class="card p-4 sm:p-6">
            <legend class="sr-only">Identificação</legend>
            <p class="label">Como você quer enviar?</p>
            <div class="grid grid-cols-2 gap-2">
                <label class="flex min-h-[64px] cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border p-2 text-center text-sm font-semibold transition"
                       :class="form.is_anonymous === '1' ? 'border-brand-500 bg-brand-50 text-brand-800 ring-1 ring-brand-500' : 'border-line bg-white'">
                    <input type="radio" class="sr-only" value="1" x-model="form.is_anonymous">
                    <x-icon name="eye-off" class="h-5 w-5" /> Anônima
                </label>
                <label class="flex min-h-[64px] cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border p-2 text-center text-sm font-semibold transition"
                       :class="form.is_anonymous === '0' ? 'border-brand-500 bg-brand-50 text-brand-800 ring-1 ring-brand-500' : 'border-line bg-white'">
                    <input type="radio" class="sr-only" value="0" x-model="form.is_anonymous">
                    <x-icon name="user" class="h-5 w-5" /> Com meu nome
                </label>
            </div>

            <div x-show="form.is_anonymous === '0'" x-transition class="mt-4">
                <label for="rname" class="label">Seu nome <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="rname" type="text" x-model="form.reporter_name" maxlength="120" class="input" :class="err('reporter_name') && 'input-error'" :aria-invalid="!!err('reporter_name')" autocomplete="name" autocapitalize="words">
                <p class="error" x-show="err('reporter_name')" x-text="err('reporter_name')"></p>
                <p class="hint">Seu nome é visto somente pela equipe e nunca é publicado.</p>
            </div>
            <p x-show="form.is_anonymous === '1'" class="mt-4 flex gap-2 rounded-xl bg-brand-50 p-3 text-sm text-brand-800">
                <x-icon name="key" class="h-5 w-5 shrink-0" />
                <span>Você receberá um <strong>protocolo</strong> e um <strong>código de acesso</strong>. Anote os dois para acompanhar sua reclamação.</span>
            </p>
        </fieldset>

        {{-- Confirmação e envio --}}
        <div class="card p-4 sm:p-6">
            <p class="mb-4 flex gap-2 rounded-xl bg-brand-50 p-3 text-sm text-brand-800">
                <x-icon name="megaphone" class="h-5 w-5 shrink-0" />
                <span>Depois de revisada pela equipe, sua reclamação (título, descrição e fotos) pode aparecer no <strong>Mural da comunidade</strong> enquanto não for resolvida. Seu nome e seus contatos <strong>nunca</strong> são publicados, e assuntos sensíveis não vão para o mural. Evite colocar dados pessoais no texto.</span>
            </p>
            <label class="flex cursor-pointer items-start gap-3">
                <input type="checkbox" x-model="form.terms" class="checkbox mt-0.5" :aria-invalid="!!err('terms')">
                <span class="text-sm text-ink">Declaro que as informações são verdadeiras e concordo com os <a href="{{ route('pages.terms') }}" target="_blank" class="font-semibold text-brand-600 underline">Termos de Uso</a> e a <a href="{{ route('pages.privacy') }}" target="_blank" class="font-semibold text-brand-600 underline">Política de Privacidade</a>.</span>
            </label>
            <p class="error" x-show="err('terms')" x-text="err('terms')"></p>

            <div x-show="submitting && files.length" x-cloak class="mt-4" role="status" aria-live="polite">
                <div class="flex justify-between text-sm font-semibold"><span x-text="progress < 100 ? 'Enviando arquivos…' : 'Registrando reclamação…'"></span><span x-text="`${progress}%`"></span></div>
                <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-brand-50"><div class="h-full rounded-full bg-brand-500 transition-all" :style="`width:${progress}%`"></div></div>
            </div>

            <button type="submit" :disabled="submitting" class="btn-primary btn-lg mt-5 w-full">
                <svg x-show="submitting" x-cloak class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 1-10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                <x-icon name="send" x-show="!submitting" /> <span x-text="submitting ? 'Enviando…' : 'Enviar reclamação'">Enviar reclamação</span>
            </button>
        </div>

    </form>
</div>
@endsection
