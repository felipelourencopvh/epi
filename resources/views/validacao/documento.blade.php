<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Validação de Documento - {{ $tipo }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Tailwind CDN --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        der: {
                            50:'#effdfb',100:'#d7fbf6',200:'#b0f5ea',300:'#7de9db',400:'#3fd3c4',
                            500:'#14b8a6',600:'#0f9487',700:'#0f766e',800:'#115e59',900:'#134e4a'
                        }
                    },
                    boxShadow:{ soft:'0 6px 20px rgba(0,0,0,.06)'}
                }
            }
        }
    </script>
    <style>
        [x-cloak]{display:none!important}
        @media print {
            .no-print { display:none !important; }
            .card { box-shadow: none !important; border: 1px solid #e5e7eb; }
            a { text-decoration: none; color: #111 !important; }
        }
    </style>
</head>
<body class="bg-zinc-100 text-zinc-900 antialiased flex flex-col min-h-screen">

@php
    // Mesmos caminhos usados na outra tela
    $barraPath = public_path('img/der/barraDeNavegacao.png');
    $logoPath  = public_path('img/der/logoBranca.png');
@endphp

{{-- TOPO INSTITUCIONAL (no-print) --}}
<div class="no-print w-full relative">
    <div
        class="h-16 md:h-20"
        style="background-image:url('{{ file_exists($barraPath) ? asset('img/der/barraDeNavegacao.png') : '' }}');
               background-size:cover;background-position:center right;background-repeat:no-repeat;
               background-color:#173463;">
    </div>
    @if(file_exists($logoPath))
        <img src="{{ asset('img/der/logoBranca.png') }}"
             alt="DER - Governo de Rondônia"
             class="pointer-events-none select-none absolute right-3 md:right-6 top-1/2 -translate-y-1/2 h-8 md:h-10">
    @endif
</div>

<main class="flex-1">
    <div class="max-w-[80rem] w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">

        {{-- Cabeçalho da página (seu card existente) --}}
        <header class="bg-white rounded-2xl shadow-soft border border-zinc-100 overflow-hidden mb-6">
            <div class="bg-der-600 h-2"></div>
            <div class="p-5 md:p-6 flex flex-col md:flex-row items-start md:items-center gap-4">
                <div class="flex items-center gap-4">
                    @if(!empty($logoBase64))
                        <img src="{{ $logoBase64 }}" alt="DER" class="w-12 h-12 object-contain">
                    @elseif(file_exists($logoPath))
                        <img src="{{ asset('img/der/logoBranca.png') }}" alt="DER" class="w-12 h-12 object-contain bg-der-700 rounded-md p-1">
                    @else
                        <div class="w-12 h-12 rounded-lg bg-der-100 flex items-center justify-center font-bold text-der-700">DER</div>
                    @endif
                    <div>
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Validação de Documento ({{ $tipo }})
                        </h1>
                        <p class="text-sm text-zinc-500">Departamento Estadual de Estradas de Rodagem e Transportes - DER</p>
                    </div>
                </div>

                <div class="md:ml-auto flex items-center gap-2">
                    <span class="inline-flex items-center gap-1 rounded-full bg-der-50 px-3 py-1 text-xs font-semibold text-der-700 ring-1 ring-inset ring-der-200">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 0 1 0 1.414l-7.25 7.25a1 1 0 0 1-1.414 0l-3-3a1 1 0 1 1 1.414-1.414l2.293 2.293 6.543-6.543a1 1 0 0 1 1.414 0Z" clip-rule="evenodd"/></svg>
                        Válido
                    </span>
                    <button id="btnPrint" class="no-print inline-flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-1.5 text-sm hover:bg-zinc-50">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M6 9V2h12v7H6Zm0 2h12v5h2a2 2 0 0 0 2-2v-3a4 4 0 0 0-4-4h-1V4H7v3H6a4 4 0 0 0-4 4v3a2 2 0 0 0 2 2h2v4h12v-4H6v-5Z"/></svg>
                        Imprimir
                    </button>
                </div>
            </div>
            <div class="px-5 md:px-6 pb-5 md:pb-6">
                <div class="text-[13px] text-zinc-500">
                    Hash: <span class="font-mono text-zinc-700 break-all" id="hashText">{{ $hash }}</span>
                </div>
                <div class="no-print mt-3 flex flex-wrap items-center gap-2">
                    <button id="btnCopyHash" class="inline-flex items-center gap-2 rounded-lg bg-zinc-900 text-white px-3 py-1.5 text-sm hover:bg-black">
                        Copiar hash
                    </button>
                    <button id="btnCopyLink" class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-1.5 text-sm hover:bg-zinc-50">
                        Copiar link
                    </button>
                    @if($pdf)
                        <a href="{{ $pdf }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-der-600 text-white px-3 py-1.5 text-sm hover:bg-der-700">
                            Abrir PDF
                        </a>
                    @endif
                </div>
            </div>
        </header>

        {{-- Meta cards + QR --}}
        <section class="grid md:grid-cols-3 gap-4 mb-6">
            <div class="md:col-span-2 card bg-white rounded-2xl shadow-soft border border-zinc-100 p-5">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <div class="text-xs uppercase tracking-wide text-zinc-500">Documento</div>
                        <div class="font-semibold">{{ $entidade }}</div>
                        <div class="text-sm mt-1">Nº: <span class="font-mono">{{ $numero }}</span></div>
                        <div class="text-sm">Emitido em: {{ \Illuminate\Support\Carbon::parse($data_emissao)->format('d/m/Y H:i') }}</div>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-zinc-500">Servidor</div>
                        <div class="font-semibold">{{ $servidor->nome ?? '-' }}</div>
                        <div class="text-sm">Matrícula: {{ $servidor->matricula ?? '-' }}</div>
                        <div class="text-sm">Função: {{ $servidor->funcao->nome ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-zinc-500">Unidade</div>
                        <div class="font-semibold">{{ $unidade->nome ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-zinc-500">Responsável</div>
                        <div class="font-semibold">{{ $responsavel->name ?? '-' }}</div>
                    </div>
                </div>
            </div>

            {{-- QR da página de validação --}}
            <div class="card bg-white rounded-2xl shadow-soft border border-zinc-100 p-5 flex flex-col items-center justify-center">
                <div class="text-xs uppercase tracking-wide text-zinc-500 mb-2">Validação</div>
                <div class="mb-2">
                    {!! QrCode::size(120)->margin(0)->generate(request()->fullUrl()) !!}
                </div>
                <div class="text-[11px] text-zinc-500 text-center break-all">{{ request()->fullUrl() }}</div>
            </div>
        </section>

        {{-- Tabela de itens --}}
        <section class="card bg-white rounded-2xl shadow-soft border border-zinc-100 p-5">
            @if($tipo === 'ENTREGA')
                <h2 class="text-base font-semibold mb-3">Itens Entregues</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm border border-zinc-200 rounded-lg overflow-hidden">
                        <thead class="bg-zinc-50 sticky top-0">
                        <tr class="text-left">
                            <th class="border-b border-zinc-200 px-3 py-2">Data</th>
                            <th class="border-b border-zinc-200 px-3 py-2">CA</th>
                            <th class="border-b border-zinc-200 px-3 py-2">Descrição</th>
                            <th class="border-b border-zinc-200 px-3 py-2 text-right">Qtd</th>
                        </tr>
                        </thead>
                        <tbody class="[&_tr:nth-child(even)]:bg-zinc-50">
                        @forelse($itens as $it)
                            <tr>
                                <td class="px-3 py-2">
                                    {{ \Illuminate\Support\Carbon::parse($it->data ?? $it->created_at)->format('d/m/Y') }}
                                </td>
                                <td class="px-3 py-2">{{ $it->epi->ca ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $it->epi->nome ?? '-' }}</td>
                                <td class="px-3 py-2 text-right">{{ $it->quantidade ?? 1 }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-3 py-4 text-center text-zinc-500" colspan="4">Sem itens.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <h2 class="text-base font-semibold mb-3">Itens Recusados</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm border border-zinc-200 rounded-lg overflow-hidden">
                        <thead class="bg-zinc-50 sticky top-0">
                        <tr class="text-left">
                            <th class="border-b border-zinc-200 px-3 py-2">CA</th>
                            <th class="border-b border-zinc-200 px-3 py-2">Descrição</th>
                            <th class="border-b border-zinc-200 px-3 py-2 text-right">Qtd</th>
                            <th class="border-b border-zinc-200 px-3 py-2">Motivo</th>
                        </tr>
                        </thead>
                        <tbody class="[&_tr:nth-child(even)]:bg-zinc-50">
                        @forelse($itens as $r)
                            <tr>
                                <td class="px-3 py-2">{{ $r->item->epi->ca ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $r->item->epi->nome ?? '-' }}</td>
                                <td class="px-3 py-2 text-right">{{ $r->item->quantidade ?? 1 }}</td>
                                <td class="px-3 py-2">{{ $r->motivo }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-3 py-4 text-center text-zinc-500" colspan="4">Sem itens.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            @if($pdf)
                <div class="mt-5 flex flex-wrap gap-2 no-print">
                    <a href="{{ $pdf }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-der-600 text-white px-4 py-2 text-sm hover:bg-der-700">
                        Abrir PDF original
                    </a>
                    <button id="btnPrint2" class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 px-4 py-2 text-sm hover:bg-zinc-50">
                        Imprimir
                    </button>
                </div>
            @endif
        </section>

        {{-- rodapé discreto impresso (continua abaixo o institucional) --}}
        <footer class="text-center text-xs text-zinc-500 mt-8 print:mt-4">
            © {{ now()->year }} DER — Governo do Estado de Rondônia. Este documento é válido somente com verificação online.
        </footer>
    </div>
</main>

{{-- RODAPÉ INSTITUCIONAL (no-print) --}}
<footer class="no-print mt-auto">
    <div class="h-1 bg-der-600"></div>
    <div class="bg-[#1f2f5c] text-white">
        <div class="max-w-[80rem] w-full mx-auto px-4 sm:px-6 lg:px-8 py-4
                    flex flex-col md:flex-row items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                @if(file_exists($logoPath))
                    <img src="{{ asset('img/der/logoBranca.png') }}" alt="Logo DER" class="h-8 md:h-10">
                @endif
                <div class="text-xs md:text-sm tracking-wide">
                    <span class="font-semibold">DEPARTAMENTO ESTADUAL DE ESTRADAS DE RODAGEM E TRANSPORTES - DER</span><br>
                    <span class="opacity-80">Governo do Estado de Rondônia</span>
                </div>
            </div>
            <div class="text-[11px] md:text-xs opacity-80">
                SGE-EPIs {{ config('app.version', 'v1.0.0') }}
            </div>
        </div>
    </div>
</footer>

<script>
    const copy = async (text) => {
        try { await navigator.clipboard.writeText(text); alert('Copiado!'); }
        catch { prompt('Copie manualmente:', text); }
    };

    document.getElementById('btnCopyHash')?.addEventListener('click', () => {
        copy(document.getElementById('hashText').innerText.trim());
    });

    document.getElementById('btnCopyLink')?.addEventListener('click', () => {
        copy(window.location.href);
    });

    const printFn = () => window.print();
    document.getElementById('btnPrint')?.addEventListener('click', printFn);
    document.getElementById('btnPrint2')?.addEventListener('click', printFn);
</script>
</body>
</html>
