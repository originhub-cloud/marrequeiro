@extends('layouts.public', ['title' => 'Meus dados', 'noindex' => true])

@section('content')
<div class="container-page py-10">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold sm:text-3xl">Meus dados</h1>
            <p class="mt-1 text-muted">Gerencie suas informações pessoais, senha e conta.</p>
        </div>
        <div class="card p-6 sm:p-8">@include('profile.partials.update-profile-information-form')</div>
        <div class="card p-6 sm:p-8">@include('profile.partials.update-password-form')</div>
        <div class="card border-red-100 p-6 sm:p-8">@include('profile.partials.delete-user-form')</div>
    </div>
</div>
@endsection
