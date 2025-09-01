<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 24px 24px 84px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color:#111; }

        /* Cabeçalho */
        .header { text-align:center; margin-bottom: 8px; }
        .header img { max-height: 80px; width:auto; display:block; margin:0 auto 6px; }
        .org  { font-weight:700; font-size: 13px; }
        .sec  { font-size: 12px; margin-top: 2px; }
        .titulo-principal { font-weight:700; font-size: 13px; margin-top: 6px; text-transform: uppercase; }
        .subtitulo { font-weight:700; font-size: 12px; margin-top: 2px; }

        /* Tabelas */
        table { width:100%; border-collapse: collapse; }
        th, td { border:1px solid #444; padding:6px; text-align:left; vertical-align: top; }
        th { background:#f5f5f5; }

        .no-border td, .no-border th { border:0 !important; }
        .compact td { padding:5px 6px; }

        .mb-6 { margin-bottom: 6px; }
        .mb-10 { margin-bottom: 10px; }
        .mb-12 { margin-bottom: 12px; }
        .linha { border-top:1px solid #999; margin:10px 0; }

        /* Termo */
        .termo-title { font-weight:700; text-align:center; margin: 8px 0 4px; }
        .termo p { margin:5px 0; line-height:1.35; text-align:justify; }

        /* Rodapé */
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
    <div class="titulo-principal">Anexo II - Ficha de Cautela e Entrega de EPI</div>
    <div class="subtitulo">FICHA DE CAUTELA DE EQUIPAMENTOS DE PROTEÇÃO INDIVIDUAL</div>
</div>

{{-- DADOS DO SERVIDOR (ENXUTO) --}}
<table class="compact mb-10">
    <tbody>
    <tr>
        <td style="width:50%;"><b>NOME DO SERVIDOR:</b> {{ $dados['servidor']['nome'] ?? '-' }}</td>
        <td style="width:50%;"><b>FUNÇÃO:</b> {{ $dados['servidor']['cargo'] ?? '-' }}</td>
    </tr>
    <tr>
        <td><b>MUDANÇA DE FUNÇÃO:</b> {{ $dados['servidor']['mudanca_funcao'] ?? '-' }}</td>
        <td><b>DATA MUDANÇA DE FUNÇÃO:</b> {{ $dados['servidor']['mudanca_data'] ?? '-' }}</td>
    </tr>
    <tr>
        <td><b>ADMISSÃO:</b> {{ $dados['servidor']['admissao'] ?? '-' }}</td>
        <td><b>DEMISSÃO:</b> {{ $dados['servidor']['demissao'] ?? '-' }}</td>
    </tr>
    </tbody>
</table>

{{-- TERMO DE RESPONSABILIDADE --}}
<div class="termo-title">TERMO DE RESPONSABILIDADE</div>
<div class="termo mb-12">
    <p>
        Declaro, para os devidos fins, que os materiais registrados nesta ficha encontram-se em meu poder, para uso em minhas atividades
        laborais. Assumo inteira responsabilidade pela conservação e guarda dos EPI’s e uniformes, bem como estou ciente da restituição
        dos mesmos quando da extinção do meu contrato de trabalho e do ressarcimento dos respectivos valores nos casos de perda e dano,
        de acordo com as Normas de Segurança do Trabalho, Art. 158 da CLT, Lei 6.514/77, Portaria 3214/78 e NR 6 (EPI), uniformes e seus
        componentes.
    </p>
    <p>
        Declaro ainda ter recebido, nesta oportunidade, instruções para uso correto dos EPI’s, sobre prevenção de acidentes, normas e
        procedimentos de segurança e dos riscos do trabalho a executar.
    </p>
    <p>
        Declaro estar ciente de que o uso é obrigatório, sob pena de ser punido conforme a Lei nº 6.514/77, art. 158 e Lei 6.889/92, art. 154,
        inciso IV. Declaro, ainda, que recebi treinamento referente ao uso e conservação do E.P.I. segundo as Normas de Segurança do Trabalho.
    </p>
</div>

{{-- PORTO VELHO (DATA) | CIENTE: SERVIDOR --}}
<table class="no-border mb-10">
    <tr>
        <td style="width:60%; border:0;">
            Porto Velho, {{ ($dados['data'] ?? $agora)->format('d') }} / {{ ($dados['data'] ?? $agora)->format('m') }} / {{ ($dados['data'] ?? $agora)->format('Y') }}
        </td>
        <td style="border:0; text-align:right;">
            <b>CIENTE:</b> {{ $dados['servidor']['nome'] ?? '-' }}
        </td>
    </tr>
</table>

{{-- TABELA DE ITENS --}}
@php
    $merTextByKey = [
        'PRIMEIRA_ENTREGA' => '4 - Primeira entrega / Admissão',
        'DANO_JUSTIFICADO' => '1 - Substituição por dano justificado',
        'DANO_PROPRIO'     => '2 - Substituição por dano próprio ou perda',
        'DEVOLUCAO'        => '3 - Devolução / Demissão / Mudança de função',
    ];
    $merTextByNum = [
        1 => '1 - Substituição por dano justificado',
        2 => '2 - Substituição por dano próprio ou perda',
        3 => '3 - Devolução / Demissão / Mudança de função',
        4 => '4 - Primeira entrega / Admissão',
    ];
@endphp

<table>
    <thead>
    <tr>
        <th style="width:120px;">DATA DA ENTREGA</th>
        <th style="width:70px;">QUANT.</th>
        <th style="width:70px;">CA</th>
        <th>DESCRIÇÃO</th>
        <th style="width:230px;">M.E.R.</th>
    </tr>
    </thead>
    <tbody>
    @forelse(($dados['itens'] ?? []) as $i)
        @php
            $get = function($item, $key, $default = null) {
                if (is_array($item)) return $item[$key] ?? $default;
                if (is_object($item)) return $item->{$key} ?? $default;
                return $default;
            };
            $dataEntrega = \Illuminate\Support\Carbon::parse($get($i, 'data', $agora));
            $qtd = $get($i, 'qtd', $get($i, 'quantidade', '-'));
            $ca = $get($i, 'ca', '-');
            $descricao = $get($i, 'nome');
            if (!$descricao) {
                $epi = is_array($i) ? ($i['epi'] ?? null) : (is_object($i) ? ($i->epi ?? null) : null);
                $descricao = is_array($epi) ? ($epi['nome'] ?? '-') : (is_object($epi) ? ($epi->nome ?? '-') : '-');
            }
            $merValue = $get($i, 'mer');
            if (is_string($merValue)) {
                $merTexto = $merTextByKey[strtoupper(trim($merValue))] ?? $merValue;
            } elseif (is_numeric($merValue)) {
                $merTexto = $merTextByNum[(int)$merValue] ?? (string)$merValue;
            } else {
                $merTexto = '-';
            }
        @endphp

        <tr>
            <td>{{ $dataEntrega->format('d/m/Y') }}</td>
            <td>{{ $qtd }}</td>
            <td>{{ $ca }}</td>
            <td>{{ $descricao }}</td>
            <td>{{ $merTexto }}</td>
        </tr>
    @empty
        <tr>
            <td colspan="5" style="text-align:center;">Sem itens de entrega.</td>
        </tr>
    @endforelse
    </tbody>
</table>
{{-- ASSINATURA + QR DE VALIDAÇÃO --}}
@php
    // Fallback seguro caso a rota ainda não esteja registrada no momento da renderização do PDF
    $validacaoUrl = app('router')->has('doc.validar')
        ? route('doc.validar', ['tipo' => 'entrega', 'hash' => $hash])
        : url('/documento/entrega/'.$hash);

    $nomeServidor    = $dados['servidor']['nome'] ?? '-';
    $cargoServidor   = $dados['servidor']['cargo'] ?? 'Servidor';
    $nomeResponsavel = $dados['responsavel']['nome'] ?? null;
    $cargoResp       = $dados['responsavel']['cargo'] ?? 'Responsável pela Entrega';

    // QR como PNG base64 (melhor compatibilidade com DomPDF)
    $qrBase64 = base64_encode(
        QrCode::format('png')->size(120)->margin(0)->generate($validacaoUrl)
    );
@endphp

<table class="no-border mb-12" style="width: 100%;">
    <tr>
        <td style="width: 68%; border:0; vertical-align:top; padding-right: 8px;">
            {{-- Assinatura Servidor (sem linha) --}}
            <div style="margin-top: 16px; text-align: center;">
                <div style="font-size:11px; font-weight:700;">
                    {{ $nomeServidor }}@if($cargoServidor), {{ $cargoServidor }}@endif
                </div>
            </div>

            {{-- Assinatura Responsável (opcional, sem linha) --}}
            @if(!empty($nomeResponsavel))
                <div style="margin-top: 18px; text-align: center;">
                    <div style="font-size:11px; font-weight:700;">
                        {{ $nomeResponsavel }}@if($cargoResp), {{ $cargoResp }}@endif
                    </div>
                </div>
            @endif

            {{-- Observação de assinaturas eletrônicas (se houver) --}}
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
    <div><b>COMPROVANTE DE ENTREGA DE EPI</b></div>
    <div class="hash">{{ $hash }}</div>
    <div>EMITIDO EM: {{ $agora->format('d/m/Y H:i') }}</div>
</div>

</body>
</html>
