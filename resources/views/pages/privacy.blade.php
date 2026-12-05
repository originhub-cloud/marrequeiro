@extends('layouts.public', ['title' => 'Política de privacidade', 'description' => 'Como o Voz do Marrequeiro trata e protege os dados pessoais dos moradores, de acordo com a LGPD.'])

@section('hero')
<x-page-hero eyebrow="LGPD" icon="lock" title="Política de privacidade" description="Como tratamos e protegemos os seus dados pessoais (Lei nº 13.709/2018, LGPD)." />
@endsection

@section('content')
<div class="container-page py-10">
    <div class="prose-content mx-auto max-w-3xl">
        <p><em>Última atualização: {{ now()->format('d/m/Y') }}.</em> Este texto descreve as práticas implementadas na plataforma. Recomenda-se revisão jurídica antes da publicação oficial.</p>
        <h2>1. Quais dados coletamos</h2>
        <ul>
            <li><strong>Reclamações identificadas:</strong> nome, telefone, e-mail e preferência de contato, informados voluntariamente.</li>
            <li><strong>Reclamações anônimas:</strong> nenhum dado de identificação. Guardamos apenas um código derivado do endereço IP (hash irreversível) para prevenção de abuso.</li>
            <li><strong>Conta de morador:</strong> nome, e-mail, telefone (opcional) e senha (armazenada com criptografia irreversível).</li>
            <li><strong>Conteúdo enviado:</strong> descrição, localização e evidências (fotos, vídeos, áudios e documentos).</li>
        </ul>
        <h2>2. Para que usamos</h2>
        <p>Exclusivamente para analisar, organizar e encaminhar as demandas da comunidade aos órgãos responsáveis, e para dar retorno a quem reclamou. <strong>Não usamos seus dados para publicidade</strong> e não os vendemos ou compartilhamos para fins comerciais.</p>
        <h2>3. O que nunca é público</h2>
        <p>Sua identidade, telefone, e-mail, número da residência e coordenadas exatas nunca são exibidos publicamente. Publicações no mural e no mapa passam por revisão da equipe, que remove informações que possam identificar moradores, vítimas ou pessoas acusadas. Localizações no mapa são aproximadas.</p>
        <h2>4. Relatórios enviados a órgãos públicos</h2>
        <p>Os relatórios comuns <strong>não</strong> contêm dados pessoais. Uma versão restrita com identificação só é gerada quando houver necessidade legal e autorização adequada, por membros da equipe com permissão específica, com registro em auditoria.</p>
        <h2>5. Segurança</h2>
        <ul>
            <li>Dados de identificação são criptografados no banco de dados.</li>
            <li>Evidências ficam em armazenamento privado, acessível apenas mediante autorização.</li>
            <li>Reclamações envolvendo violência, ameaças e conflitos têm acesso restrito dentro da equipe.</li>
            <li>Ações administrativas são registradas em trilha de auditoria.</li>
        </ul>
        <h2>6. Retenção e exclusão</h2>
        <p>Dados de identificação de reclamações encerradas ou arquivadas são removidos automaticamente após <strong>{{ $retention }} meses</strong>, mantendo-se apenas informações estatísticas não identificáveis. Você pode excluir sua conta a qualquer momento em “Meus dados”.</p>
        <h2>7. Seus direitos</h2>
        <p>Você pode solicitar acesso, correção, anonimização ou exclusão dos seus dados pela <a href="{{ route('pages.contact') }}">página de contato</a>.</p>
    </div>
</div>
@endsection
