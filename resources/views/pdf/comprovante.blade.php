<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 30px 28px 90px 28px; } /* espaço p/ rodapé */
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color:#111; }

        /* Cabeçalho */
        .header { text-align:center; margin-bottom: 10px; }
        .header img { max-height: 90px; width: auto; display:block; margin: 0 auto 6px auto; }
        .org  { font-weight: bold; font-size: 14px; }
        .sec  { font-size: 12px; margin-top: 2px; }
        .titulo { font-weight: bold; font-size: 14px; margin: 10px 0 0 0; }
        .sub  { font-weight: bold; font-size: 13px; margin: 2px 0 10px 0; }

        table { width:100%; border-collapse: collapse; }
        th, td { border:1px solid #444; padding:6px; text-align:left; }
        th { background:#f2f2f2; }
        .mb-8 { margin-bottom: 8px; }

        /* Assinaturas */
        .assinatura { margin-top: 16px; font-size: 12px; }
        .assinatura p { margin: 8px 0; line-height: 1.35; }
        .assinatura b { font-weight: 700; }

        /* Rodapé fixo */
        .footer {
            position: fixed; left: 0; right: 0; bottom: 18px;
            text-align: center; font-size: 11px; color: #777;
        }
        .footer .hash { font-weight: 700; letter-spacing: 0.5px; }
        .divider { border-top:1px solid #999; margin: 14px 0; }
    </style>
</head>
<body>

<!-- CABEÇALHO -->
<div class="header">
    @if($logoBase64)
        <img src="{{ $logoBase64 }}" alt="Governo de Rondônia">
    @endif
    <div class="org">
        {{ $dados['cabecalho']['org'] ?? 'GOVERNO DO ESTADO DE RONDÔNIA' }}
    </div>
    <div class="sec">
        {{ $dados['cabecalho']['secretaria'] ?? 'Departamento Estadual de Estradas de Rodagem e Transportes - DER' }}
    </div>
    <div class="titulo">{{ $dados['cabecalho']['titulo'] ?? 'RELATÓRIO' }}</div>
    <div class="sub">
        {{ $dados['cabecalho']['subtitulo'] ?? ($tipo === 'SOLICITACAO' ? 'COMPROVANTE DE SOLICITAÇÃO DE EPI' : 'COMPROVANTE DE ENTREGA DE EPI') }}
    </div>
</div>

<!-- METADADOS (quem/unidade) -->
@if(($dados['servidor'] ?? null) || ($dados['unidade'] ?? null))
    <table class="mb-8">
        <tbody>
        @if($dados['servidor'] ?? null)
            <tr>
                <td><b>SERVIDOR:</b> {{ $dados['servidor']['nome'] ?? '-' }}</td>
                <td><b>MATRÍCULA:</b> {{ $dados['servidor']['matricula'] ?? '-' }}</td>
            </tr>
            <tr>
                <td><b>CARGO:</b> {{ $dados['servidor']['cargo'] ?? '-' }}</td>
                <td><b>UNIDADE:</b> {{ $dados['unidade']['nome'] ?? '-' }}</td>
            </tr>
        @else
            <tr>
                <td colspan="2"><b>UNIDADE SOLICITANTE:</b> {{ $dados['unidade']['nome'] ?? '-' }}</td>
            </tr>
        @endif
        <tr>
            <td><b>DATA:</b> {{ ($dados['data'] ?? $agora)->format('d/m/Y H:i') }}</td>
            <td><b>TIPO:</b> {{ $tipo }}</td>
        </tr>
        </tbody>
    </table>
@endif

<!-- ITENS -->
<table>
    <thead>
    <tr>
        <th>CA</th>
        <th>EPI</th>
        <th>Quantidade</th>
        <th>Tipo</th>
    </tr>
    </thead>
    <tbody>
    @foreach(($dados['itens'] ?? []) as $i)
        <tr>
            <td>{{ $i['ca'] ?? '-' }}</td>
            <td>{{ $i['nome'] ?? '-' }}</td>
            <td>{{ $i['qtd'] ?? '-' }}</td>
            <td>{{ $i['tipo'] ?? 'UN' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<!-- ASSINATURAS (modelo da imagem 4) -->
@if(!empty($dados['assinaturas']))
    <div class="assinatura">
        <div class="divider"></div>
        @foreach($dados['assinaturas'] as $ass)
            <p>
                Este documento foi assinado por
                <b>{{ $ass['nome'] ?? '-' }}{{ isset($ass['cargo']) ? ', '.$ass['cargo'] : '' }}</b>,
                em <b>{{ \Illuminate\Support\Carbon::parse($ass['data'] ?? $agora)->format('d/m/Y H:i:s') }}</b>,
                utilizando o {{ $ass['sistema'] ?? 'Sistema de Gestão de EPIs' }}.
            </p>
            @if(!$loop->last)
                <div class="divider"></div>
            @endif
        @endforeach
    </div>
@endif

<!-- RODAPÉ -->
<div class="footer">
    <div><b>{{ $dados['cabecalho']['subtitulo'] ?? ($tipo === 'SOLICITACAO' ? 'COMPROVANTE DE SOLICITAÇÃO DE EPI' : 'COMPROVANTE DE ENTREGA DE EPI') }}</b></div>
    <div class="hash">{{ $hash }}</div>
    <div>EMITIDO EM: {{ $agora->format('d/m/Y H:i') }}</div>
</div>

</body>
</html>
