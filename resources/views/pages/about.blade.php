@extends('layouts.public', ['title' => 'Sobre o projeto', 'description' => 'Conheça o Voz do Marrequeiro: quem somos, como trabalhamos e nosso compromisso com a comunidade e com a privacidade dos moradores.'])

@section('hero')
<x-page-hero eyebrow="Sobre" icon="info" title="Sobre o Voz do Marrequeiro" :description="config('voz.slogan')" />
@endsection

@section('content')
<div class="container-page py-10">
    <div class="mx-auto grid max-w-5xl gap-10 lg:grid-cols-3">
        <div class="prose-content lg:col-span-2">
            <h2>O que é</h2>
            <p>O <strong>Voz do Marrequeiro</strong> é uma plataforma independente de participação comunitária, fiscalização cidadã e encaminhamento de demandas públicas. Aqui, moradores registram problemas da comunidade, apresentam evidências e acompanham cada etapa até a solução.</p>
            <h2>Como trabalhamos</h2>
            <p>Uma equipe de voluntários analisa as reclamações recebidas, agrupa problemas semelhantes em demandas coletivas, define prioridades e organiza relatórios semanais. Esses relatórios são encaminhados aos órgãos e representantes responsáveis, como a Prefeitura, secretarias municipais, o vereador representante da comunidade e a imprensa local.</p>
            <p>Todo encaminhamento é registrado: quando foi enviado, a quem, por qual meio e qual foi a resposta. Quando um problema é solucionado, verificamos a solução antes de divulgá-la como resultado.</p>
            <h2>Nossos princípios</h2>
            <ul>
                <li><strong>Privacidade:</strong> a identidade de quem reclama nunca é divulgada. Reclamações podem ser anônimas.</li>
                <li><strong>Responsabilidade:</strong> publicamos apenas conteúdo revisado, sem acusações pessoais nem exposição de vítimas.</li>
                <li><strong>Transparência:</strong> cada reclamação tem um histórico acompanhável pelo protocolo.</li>
                <li><strong>Independência:</strong> o projeto não tem vínculo partidário e não usa dados dos moradores para publicidade.</li>
            </ul>
        </div>
        <aside class="space-y-4">
            <div class="card p-6">
                <h3 class="font-bold">Participe</h3>
                <p class="mt-1 text-sm text-muted">Sua reclamação é o primeiro passo para a mudança.</p>
                <a href="{{ route('complaints.create') }}" class="btn-green mt-4 w-full">Fazer uma reclamação</a>
                <a href="{{ route('pages.contact') }}" class="btn-secondary mt-2 w-full">Fale conosco</a>
            </div>
        </aside>
    </div>
</div>
@endsection
