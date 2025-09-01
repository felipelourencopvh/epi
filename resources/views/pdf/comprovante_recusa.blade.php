<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 24px 24px 84px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color:#111; }

        .header { text-align:center; margin-bottom: 8px; }
        .header img { max-height: 80px; width:auto; display:block; margin:0 auto 6px; }
        .org  { font-weight:700; font-size: 13px; }
        .sec  { font-size: 12px; margin-top: 2px; }
        .titulo-principal { font-weight:700; font-size: 13px; margin-top: 6px; text-transform: uppercase; }
        .subtitulo { font-weight:700; font-size: 12px; margin-top: 2px; text-transform: uppercase; }

        table { width:100%; border-collapse: collapse; }
        th, td { border:1px solid #444; padding:6px; text-align:left; vertical-align: top; }
        th { background:#f5f5f5; }

        .no-border td, .no-border th { border:0 !important; }
        .mb-8 { margin-bottom: 8px; }
        .mb-10 { margin-bottom: 10px; }
        .mb-12 { margin-bottom: 12px; }
        .caixa { border:1px solid #444; padding:10px; }
        .center { text-align:center; }
        .linha { border-top:1px solid #999; margin:10px 0; }

        .footer {
            position: fixed; left:0; right:0; bottom:16px;
            text-align:center; font-size:11px; color:#777;
        }
        .footer .hash { font-weight:700; letter-spacing:.5px; }
    </style>
</head>
<body>

{{-- CABEÇALHO --}}
<div class="header">
    @if(!empty($logoBase64))
        <img src="{{ $logoBase64 }}" alt="Governo de Rondônia">
    @endif
    <div class="org">{{ $dados['cabecalho']['org'] ?? 'GOVERNO DO ESTADO DE RONDÔNIA' }}</div>
    <div class="sec">{{ $dados['cabecalho']['secretaria'] ?? 'Departamento Estadual de Estradas de Rodagem e Transportes - DER' }}</div>
   <!-- <div class="titulo-principal">Anexo IV - Modelo de termo de recusa</div> -->
    <div class="subtitulo">TERMO DE RECUSA</div>
</div>

{{-- QUADRO SUPERIOR (SETOR/DATA e dados básicos) --}}
<table class="mb-10">
    <tr>
        <td><b>SETOR:</b> {{ $dados['setor'] ?? ($dados['unidade']['nome'] ?? '-') }}</td>
        <td style="width:35%;"><b>DATA:</b> {{ ($dados['data'] ?? $agora)->format('d/m/Y') }}</td>
    </tr>
    <tr>
        <td><b>Nome do Servidor:</b> {{ $dados['servidor']['nome'] ?? '-' }}</td>
        <td><b>Matrícula:</b> {{ $dados['servidor']['matricula'] ?? '-' }}</td>
    </tr>
    <tr>
        <td><b>Cargo/Função:</b> {{ $dados['servidor']['cargo'] ?? '-' }}</td>
        <td><b>Chefe Imediato:</b> {{ $dados['chefe_imediato'] ?? '-' }}</td>
    </tr>
</table>

{{-- TÍTULO CENTRAL --}}
<div class="center" style="font-weight:700; margin-bottom:8px;">TERMO DE RECUSA</div>

{{-- TEXTO DO TERMO (conforme modelo) --}}
<div class="caixa mb-12">
    <p>
        Declaro que o servidor acima, lotado nesta residência, recusou-se a receber os
        EPI’s conforme relacionados abaixo:
    </p>

    {{-- A lista do modelo original é em vermelho; aqui usaremos a tabela abaixo.
         Se quiser, pode manter uma lista textual opcional. --}}

    <p>
        Declaro ainda, que de acordo a Norma Regulamentadora do Ministério do Trabalho e Emprego (MTE), NR-06,
        item 6.6 que trata da responsabilidade do Empregador e item 6.7 que trata da responsabilidade dos empregados, onde discorre:
    </p>
    <p><b>6.6.1</b> Cabe ao empregador quanto ao EPI: fornecer o adequado, exigir o seu uso e registrar o seu fornecimento, dentre outras responsabilidades.</p>
    <p><b>6.7.1</b> Cabe ao empregado quanto ao EPI: usar, utilizando-o apenas para a finalidade a que se destina; responsabilizar-se pela guarda e conservação; comunicar ao empregador qualquer alteração que o torne impróprio para uso; e, cumprir as determinações do empregador sobre o uso adequado.</p>
</div>

{{-- TABELA DE ITENS RECUSADOS --}}
<table class="mb-10">
    <thead>
    <tr>
        <th style="width:70px;">QUANT.</th>
        <th style="width:80px;">CA</th>
        <th>DESCRIÇÃO</th>
        <th style="width:35%;">MOTIVO DA RECUSA</th>
    </tr>
    </thead>
    <tbody>
    @forelse(($dados['itens'] ?? []) as $i)
        <tr>
            <td>{{ $i['qtd'] ?? $i['quantidade'] ?? '-' }}</td>
            <td>{{ $i['ca'] ?? '-' }}</td>
            <td>{{ $i['nome'] ?? ($i['epi']['nome'] ?? '-') }}</td>
            <td>{{ $i['motivo'] ?? '-' }}</td>
        </tr>
    @empty
        <tr>
            <td colspan="4" class="center">Sem itens recusados.</td>
        </tr>
    @endforelse
    </tbody>
</table>

{{-- ASSINATURAS (opcional) --}}
{{-- ASSINATURA + QR DE VALIDAÇÃO (RECUSA) --}}
@php
    // URL pública de validação (com fallback caso a rota ainda não esteja registrada)
    $validacaoUrl = app('router')->has('doc.validar')
        ? route('doc.validar', ['tipo' => 'recusa', 'hash' => $hash])
        : url('/documento/recusa/'.$hash);

    $nomeServidor    = $dados['servidor']['nome']  ?? '-';
    $cargoServidor   = $dados['servidor']['cargo'] ?? 'Servidor';

    // Se quiser exibir também o responsável, passe em $dados['responsavel'] no payload
    $nomeResponsavel = $dados['responsavel']['nome']  ?? null;
    $cargoResp       = $dados['responsavel']['cargo'] ?? 'Responsável pela Entrega';

    // QR como PNG base64 (mais seguro com DomPDF)
    $qrBase64 = base64_encode(
        QrCode::format('png')->size(120)->margin(0)->generate($validacaoUrl)
    );
@endphp

<table class="no-border mb-12" style="width: 100%;">
    <tr>
        {{-- Coluna das assinaturas (sem linhas/títulos) --}}
        <td style="width: 68%; border:0; vertical-align:top; padding-right: 8px;">
            <div style="margin-top: 16px; text-align: center;">
                <div style="font-size:11px; font-weight:700;">
                    {{ $nomeServidor }}@if($cargoServidor), {{ $cargoServidor }}@endif
                </div>
            </div>

            @if(!empty($nomeResponsavel))
                <div style="margin-top: 18px; text-align: center;">
                    <div style="font-size:11px; font-weight:700;">
                        {{ $nomeResponsavel }}@if($cargoResp), {{ $cargoResp }}@endif
                    </div>
                </div>
            @endif

            {{-- Log das assinaturas eletrônicas, se existirem --}}
            @if(!empty($dados['assinaturas']))
                <div style="margin-top: 12px; font-size:11px; line-height:1.35;">
                    @foreach($dados['assinaturas'] as $ass)
                        <div style="margin-top:4px;">
                            Documento assinado por <b>{{ $ass['nome'] ?? '-' }}{{ isset($ass['cargo']) ? ', '.$ass['cargo'] : '' }}</b>
                            em <b>{{ \Illuminate\Support\Carbon::parse($ass['data'] ?? $agora)->format('d/m/Y H:i:s') }}</b>
                            utilizando o {{ $ass['sistema'] ?? 'SGE-EPIs' }}.
                        </div>
                    @endforeach
                </div>
            @endif
        </td>

        {{-- Coluna do QR --}}
        <td style="width: 32%; border:0; text-align:center; vertical-align:top; padding-left: 8px;">
            <img src="data:image/png;base64,{{ $qrBase64 }}" alt="QR Code" style="width:120px; height:auto;">
            <div style="font-size:10px; margin-top:6px;">
                Valide este documento em:<br>
                <span style="word-break: break-all;">{{ $validacaoUrl }}</span>
            </div>
        </td>
    </tr>
</table>


{{-- RODAPÉ --}}
<div class="footer">
    <div><b>TERMO DE RECUSA</b></div>
    <div class="hash">{{ $hash ?? '' }}</div>
    <div>EMITIDO EM: {{ ($dados['data'] ?? $agora)->format('d/m/Y H:i') }}</div>
</div>

</body>
</html>
