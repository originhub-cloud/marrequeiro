@extends('layouts.public', ['title' => 'Termos de uso', 'description' => 'Regras de uso da plataforma Voz do Marrequeiro.'])

@section('hero')
<x-page-hero eyebrow="Termos" icon="scale" title="Termos de uso" description="Regras para uma participação responsável e respeitosa." />
@endsection

@section('content')
<div class="container-page py-10">
    <div class="prose-content mx-auto max-w-3xl">
        <p><em>Última atualização: {{ now()->format('d/m/Y') }}.</em> Recomenda-se revisão jurídica antes da publicação oficial.</p>
        <h2>1. Finalidade</h2>
        <p>O Voz do Marrequeiro é um canal comunitário e independente para registrar, organizar e encaminhar problemas que afetam a comunidade. <strong>Não é um serviço de emergência</strong> nem um órgão público. Em emergências, ligue 190, 192 ou 193.</p>
        <h2>2. Compromissos do usuário</h2>
        <ul>
            <li>Informar fatos verdadeiros, de boa-fé.</li>
            <li>Não fazer acusações pessoais, ofensas, discursos de ódio ou exposição de terceiros.</li>
            <li>Não enviar conteúdo ilegal, imagens íntimas, ou dados de outras pessoas sem necessidade.</li>
            <li>Não usar a plataforma para fins político-partidários ou comerciais.</li>
        </ul>
        <h2>3. Moderação</h2>
        <p>Nenhuma reclamação é publicada automaticamente. A equipe pode editar o texto de publicações públicas para remover dados sensíveis, e pode arquivar reclamações que violem estes termos.</p>
        <h2>4. Encaminhamentos</h2>
        <p>A equipe encaminha as demandas aos órgãos competentes, mas não garante prazo ou solução, que dependem dos responsáveis. O andamento é informado no acompanhamento do protocolo.</p>
        <h2>5. Apoios e votações</h2>
        <p>Cada conta pode apoiar uma demanda uma única vez e votar uma vez por enquete. Criação de contas falsas para manipular resultados é proibida e pode levar à desativação.</p>
        <h2>6. Privacidade</h2>
        <p>O tratamento de dados segue a <a href="{{ route('pages.privacy') }}">Política de Privacidade</a>.</p>
    </div>
</div>
@endsection
