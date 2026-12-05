<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>{{ $report->title }}</title>
<style>
    @page { margin: 14mm 14mm 16mm 14mm; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #13213F; line-height: 1.55; }
    p { margin: 0 0 6px; }
    .muted { color: #5A6683; }

    /* Cabeçalho */
    .hero { background: #183474; border-radius: 14px; padding: 18px 20px 16px; text-align: center; color: #fff; }
    .hero .brand { font-size: 9pt; font-weight: bold; letter-spacing: 3px; color: #FFD84D; text-transform: uppercase; margin-top: 8px; }
    .hero h1 { font-size: 17pt; line-height: 1.25; margin: 6px 0 4px; color: #fff; }
    .hero .slogan { font-size: 9pt; color: #C9D6F5; font-style: italic; margin: 0; }
    .stripe { width: 100%; border-collapse: collapse; margin: 8px 0 0; }
    .stripe td { height: 4px; padding: 0; }

    /* Títulos de seção */
    table.section { margin: 20px 0 10px; border-collapse: collapse; }
    table.section td { padding: 0; vertical-align: middle; }
    table.section td.num { width: 24px; height: 24px; text-align: center; border-radius: 12px; background: #EBB30A; color: #142A5C; font-weight: bold; font-size: 9.5pt; }
    table.section td.t { padding-left: 9px; font-size: 12.5pt; font-weight: bold; color: #1B3F94; }

    /* Resumo */
    .total { border-radius: 14px; background: #EEF4FF; border: 1px solid #DCE7FD; padding: 16px 10px; text-align: center; }
    .total .n { font-size: 34pt; font-weight: bold; color: #1B3F94; line-height: 1; display: block; }
    .total .l { font-size: 8.5pt; color: #5A6683; text-transform: uppercase; letter-spacing: 1.5px; margin-top: 6px; display: block; }

    /* Reclamações */
    .item { page-break-inside: avoid; border: 1px solid #E1E7F2; border-left: 5px solid #2563D6; border-radius: 10px; padding: 11px 14px 10px; margin-bottom: 10px; background: #fff; }
    .item h3 { font-size: 11pt; color: #13213F; margin: 0 0 4px; }
    .date { display: inline-block; background: #F5F8FD; border: 1px solid #E1E7F2; color: #5A6683; border-radius: 10px; padding: 1px 8px; font-size: 7.5pt; margin-bottom: 7px; }
    .item .desc { color: #2B3A5C; margin: 0; }
    .annex-ref { margin: 6px 0 0; font-size: 7.5pt; color: #1D4FBA; font-weight: bold; }
    .annex { page-break-inside: avoid; margin-bottom: 14px; border: 1px solid #E1E7F2; border-radius: 10px; padding: 10px 12px 12px; text-align: center; }
    .annex-title { text-align: left; font-size: 10pt; font-weight: bold; color: #13213F; margin: 0 0 8px; }
    .annex-num { display: inline-block; background: #EEF4FF; color: #1B3F94; border-radius: 8px; padding: 1px 7px; font-size: 7.5pt; margin-right: 6px; }
    .annex img { max-width: 100%; max-height: 105mm; border-radius: 6px; }
    .restricted-id { margin-top: 6px; font-size: 8pt; color: #B42318; }

    /* Conclusão */
    .conclusion p { margin-bottom: 8px; }
    .box { background: #FFFBEA; border: 1px solid #FFE68A; border-radius: 10px; padding: 10px 14px; margin-top: 8px; }
    .box strong { color: #9C6C08; }
    .note { margin-top: 18px; padding-top: 10px; border-top: 1px solid #E1E7F2; font-size: 7.5pt; color: #5A6683; }
    .restricted { margin-top: 10px; border: 2px solid #D92D20; border-radius: 8px; color: #B42318; padding: 8px 10px; font-weight: bold; font-size: 8.5pt; background: #fff; text-align: left; }
</style>
</head>
<body>

{{-- CABEÇALHO (centralizado) --}}
<div class="hero">
    <img src="{{ $logo }}" alt="Brasão do P.A. Marrequeiro" style="height: 30mm;">
    <p class="brand">{{ config('voz.name') }}</p>
    <h1>{{ $report->title }}</h1>
    <p class="slogan">{{ config('voz.slogan') }}</p>
    @if($restricted)
        <div class="restricted">
            VERSÃO RESTRITA: contém dados pessoais de identificação dos reclamantes, protegidos pela LGPD (Lei 13.709/2018).
            Uso exclusivo do destinatário para a finalidade informada. Proibida a divulgação.
            @if($report->restricted_justification)<br><span style="font-weight: normal;">Finalidade: {{ $report->restricted_justification }}</span>@endif
        </div>
    @endif
</div>
<table class="stripe"><tr><td style="background:#0EA5E9;"></td><td style="background:#E1E7F2;"></td><td style="background:#FBCB1F;"></td></tr></table>

{{-- RESUMO EXECUTIVO: somente a quantidade --}}
@php $total = $complaints->count(); $n = 1; @endphp
<table class="section"><tr><td class="num">{{ $n++ }}</td><td class="t">Resumo executivo</td></tr></table>
<div class="total">
    <span class="n">{{ $total }}</span>
    <span class="l">{{ $total === 1 ? 'reclamação registrada' : 'reclamações registradas' }}</span>
</div>

{{-- DETALHAMENTO: título, data e descrição --}}
@if($complaints->isNotEmpty())
    <table class="section"><tr><td class="num">{{ $n++ }}</td><td class="t">Detalhamento</td></tr></table>
    @foreach($complaints as $c)
        <div class="item" style="border-left-color: {{ $c->category?->color ?: '#2563D6' }};">
            <h3>{{ $c->title }}</h3>
            <span class="date">{{ $c->created_at->format('d/m/Y') }}</span>
            <p class="desc">{!! nl2br(e(\Illuminate\Support\Str::limit($c->description, 1500))) !!}</p>
            @if($restricted && $c->hasIdentification())
                <p class="restricted-id"><strong>Identificação (restrito):</strong> {{ $c->reporter_name }}@if($c->reporter_phone) · {{ $c->reporter_phone }}@endif @if($c->reporter_email) · {{ $c->reporter_email }}@endif</p>
            @endif
            @if(! empty($images[$c->id]))
                <p class="annex-ref">{{ count($images[$c->id]) === 1 ? '1 imagem' : count($images[$c->id]).' imagens' }} em Anexos</p>
            @endif
        </div>
    @endforeach
@endif

{{-- CONCLUSÃO --}}
<table class="section"><tr><td class="num">{{ $n++ }}</td><td class="t">Conclusão</td></tr></table>
<div class="conclusion">
    @if($report->conclusion)
        @foreach(preg_split("/\n\s*\n/", trim($report->conclusion)) as $paragraph)<p>{{ $paragraph }}</p>@endforeach
    @endif
    @if($report->expected_actions)
        <div class="box"><strong>Providências solicitadas</strong><br>{!! nl2br(e($report->expected_actions)) !!}</div>
    @endif
</div>

<p class="note">
    Este relatório consolida relatos enviados por moradores à plataforma {{ config('voz.name') }} e analisados pela equipe antes da emissão.
    @unless($restricted) Os dados pessoais dos reclamantes foram omitidos, em conformidade com a LGPD. @endunless
    @if($contact)Para responder, utilize o e-mail {{ $contact }}.@endif
    @if($report->finalizer)<br>Finalizado por {{ $report->finalizer->name }} em {{ $report->finalized_at?->format('d/m/Y H:i') }}.@endif
</p>

{{-- ANEXOS: imagens enviadas, cada uma com o título da reclamação acima --}}
@if(! empty($images))
    <div style="page-break-before: always;"></div>
    <table class="section"><tr><td class="num">{{ $n++ }}</td><td class="t">Anexos</td></tr></table>
    @php $a = 1; @endphp
    @foreach($complaints as $c)
        @foreach($images[$c->id] ?? [] as $img)
            <div class="annex">
                <p class="annex-title"><span class="annex-num">Anexo {{ $a++ }}</span> {{ $c->title }}</p>
                <img src="{{ $img }}" alt="Imagem anexada à reclamação {{ $c->title }}">
            </div>
        @endforeach
    @endforeach
@endif


</body>
</html>
