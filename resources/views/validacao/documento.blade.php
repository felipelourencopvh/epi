<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Validação de Documento - {{ $tipo }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.tailwindcss.com" rel="preload" as="style" onload="this.rel='stylesheet'">
</head>
<body class="bg-zinc-100 text-zinc-900">
<div class="max-w-3xl mx-auto p-6">
    <div class="bg-white rounded-xl shadow p-6">
        <h1 class="text-xl font-bold mb-2">Validação de Documento ({{ $tipo }})</h1>
        <p class="text-sm text-zinc-500 mb-4">Hash: <span class="font-mono">{{ $hash }}</span></p>

        <div class="grid md:grid-cols-2 gap-4 mb-6">
            <div>
                <div class="text-sm text-zinc-600">Documento</div>
                <div class="font-semibold">{{ $entidade }}</div>
                <div class="text-sm mt-1">Nº: <span class="font-mono">{{ $numero }}</span></div>
                <div class="text-sm">Emitido em: {{ \Illuminate\Support\Carbon::parse($data_emissao)->format('d/m/Y H:i') }}</div>
            </div>
            <div>
                <div class="text-sm text-zinc-600">Servidor</div>
                <div class="font-semibold">{{ $servidor->nome ?? '-' }}</div>
                <div class="text-sm">Matrícula: {{ $servidor->matricula ?? '-' }}</div>
                <div class="text-sm">Função: {{ $servidor->funcao->nome ?? '-' }}</div>
            </div>
            <div>
                <div class="text-sm text-zinc-600">Unidade</div>
                <div class="font-semibold">{{ $unidade->nome ?? '-' }}</div>
            </div>
            <div>
                <div class="text-sm text-zinc-600">Responsável</div>
                <div class="font-semibold">{{ $responsavel->name ?? '-' }}</div>
            </div>
        </div>

        @if($tipo === 'ENTREGA')
            <h2 class="font-semibold mb-2">Itens Entregues</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm border">
                    <thead class="bg-zinc-50">
                    <tr>
                        <th class="border px-2 py-1 text-left">Data</th>
                        <th class="border px-2 py-1 text-left">CA</th>
                        <th class="border px-2 py-1 text-left">Descrição</th>
                        <th class="border px-2 py-1 text-right">Qtd</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($itens as $it)
                        <tr>
                            <td class="border px-2 py-1">
                                {{ \Illuminate\Support\Carbon::parse($it->data ?? $it->created_at)->format('d/m/Y') }}
                            </td>
                            <td class="border px-2 py-1">{{ $it->epi->ca ?? '-' }}</td>
                            <td class="border px-2 py-1">{{ $it->epi->nome ?? '-' }}</td>
                            <td class="border px-2 py-1 text-right">{{ $it->quantidade ?? 1 }}</td>
                        </tr>
                    @empty
                        <tr><td class="border px-2 py-2 text-center" colspan="4">Sem itens.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <h2 class="font-semibold mb-2">Itens Recusados</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm border">
                    <thead class="bg-zinc-50">
                    <tr>
                        <th class="border px-2 py-1 text-left">CA</th>
                        <th class="border px-2 py-1 text-left">Descrição</th>
                        <th class="border px-2 py-1 text-right">Qtd</th>
                        <th class="border px-2 py-1 text-left">Motivo</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($itens as $r)
                        <tr>
                            <td class="border px-2 py-1">{{ $r->item->epi->ca ?? '-' }}</td>
                            <td class="border px-2 py-1">{{ $r->item->epi->nome ?? '-' }}</td>
                            <td class="border px-2 py-1 text-right">{{ $r->item->quantidade ?? 1 }}</td>
                            <td class="border px-2 py-1">{{ $r->motivo }}</td>
                        </tr>
                    @empty
                        <tr><td class="border px-2 py-2 text-center" colspan="4">Sem itens.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if($pdf)
            <div class="mt-6">
                <a href="{{ $pdf }}" target="_blank" class="inline-flex items-center px-4 py-2 rounded bg-zinc-900 text-white">Abrir PDF original</a>
            </div>
        @endif
    </div>
</div>
</body>
</html>
