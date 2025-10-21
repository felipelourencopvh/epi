<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Terminal de Aceite - Entregas</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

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
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak]{ display:none!important; }
        @media print {.no-print{display:none!important}}
    </style>
</head>
<body class="bg-zinc-100 text-zinc-900 antialiased flex flex-col min-h-screen">

@php
    $pdfUrl        = session('pdf_url');
    $pdfRecusaUrl  = session('pdf_recusa_url');
    $showModal     = session()->has('confirmado') && ($pdfUrl || $pdfRecusaUrl);
    $servidor      = session('servidor_nome');

    $barraPath = public_path('img/der/barraDeNavegacao.png');
    $logoPath  = public_path('img/der/logoBranca.png');
@endphp

{{-- Barra institucional --}}
<div class="no-print w-full relative">
    <div
        class="h-16 md:h-20"
        style="background-image:url('{{ file_exists($barraPath) ? asset('img/der/barraDeNavegacao.png') : '' }}');
           background-size:cover;background-position:center right;background-repeat:no-repeat;
           background-color:#173463;">
    </div>

    @if(file_exists($logoPath))
        <img
            src="{{ asset('img/der/logoBranca.png') }}"
            alt="DER - Governo de Rondônia"
            class="pointer-events-none select-none absolute right-3 md:right-6 top-1/2 -translate-y-1/2 h-8 md:h-10"
        >
    @else
        <div class="absolute right-3 md:right-6 top-1/2 -translate-y-1/2 text-white/90 text-xs md:text-sm">
            DER • Governo de Rondônia
        </div>
    @endif
</div>

<div class="max-w-[80rem] w-full mx-auto px-4 sm:px-6 lg:px-8 py-8"
     x-data="{ showModal: {{ $showModal ? 'true' : 'false' }} }">

    {{-- Header --}}
    <header class="bg-white rounded-2xl shadow-soft border border-zinc-100 overflow-hidden mb-12">
        <div class="bg-der-600 h-2"></div>
        <div class="p-5 md:p-6">
            <div class="flex flex-col md:flex-row md:items-center gap-3">
                <div>
                    <h1 class="text-xl md:text-2xl font-bold tracking-tight">Terminal de Aceite</h1>
                    <p class="text-sm text-zinc-500">Localize o servidor e finalize o aceite dos EPIs.</p>
                </div>
                <div class="md:ml-auto flex items-center gap-2">
                    <span class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700 ring-1 ring-inset ring-zinc-200">
                        Pendentes: {{ $pendentes->count() }}
                    </span>
                </div>
            </div>

            {{-- Busca --}}
            <form method="GET" class="mt-4">
                <div class="relative w-full max-w-2xl">
                    <input
                        class="w-full rounded-xl border border-zinc-300 px-4 py-2.5 pr-24 focus:outline-none focus:ring-2 focus:ring-der-200"
                        name="q" value="{{ request('q') }}" placeholder="Busque por nome ou matrícula..."
                    />
                    <div class="absolute inset-y-0 right-0 pr-1.5 flex items-center gap-1">
                        @if(request('q'))
                            <a href="{{ route('aceite.index') }}"
                               class="text-sm px-3 py-1.5 rounded-lg border border-zinc-200 bg-white hover:bg-zinc-50">Limpar</a>
                        @endif
                        <button class="text-sm px-3 py-1.5 rounded-lg bg-der-600 text-white hover:bg-der-700">Buscar</button>
                    </div>
                </div>
            </form>
        </div>
    </header>

    {{-- 🔹 Pendentes --}}
    <section class="bg-white rounded-2xl shadow-soft border border-zinc-100 overflow-hidden mb-10">
        <div class="p-4 border-b border-zinc-200 bg-zinc-50 font-semibold text-zinc-700">
            Pendentes de Assinatura ({{ $pendentes->count() }})
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-50">
                <tr class="text-left">
                    <th class="p-3 border-b border-zinc-200">Servidor</th>
                    <th class="p-3 border-b border-zinc-200">Matrícula</th>
                    <th class="p-3 border-b border-zinc-200">Unidade</th>
                    <th class="p-3 border-b border-zinc-200 w-40">Ações</th>
                </tr>
                </thead>
                <tbody class="[&_tr:nth-child(even)]:bg-zinc-50">
                @forelse($pendentes as $e)
                    <tr class="border-t border-zinc-200">
                        <td class="p-3 font-medium">
                            {{ $e->servidor?->nome }}
                            @if($e->servidor?->funcao?->nome)
                                <div class="text-xs text-zinc-500">{{ $e->servidor?->funcao?->nome }}</div>
                            @endif
                        </td>
                        <td class="p-3">{{ $e->servidor?->matricula }}</td>
                        <td class="p-3">{{ $e->unidade?->nome }}</td>
                        <td class="p-3">
                            <a href="{{ route('aceite.selecionar', $e) }}"
                               class="inline-flex items-center gap-2 rounded-lg bg-der-600 text-white px-3 py-1.5 hover:bg-der-700">
                                Iniciar aceite
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-8 text-center text-zinc-500">Nenhuma entrega pendente.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- 🔹 Já assinadas --}}
    <section class="bg-white rounded-2xl shadow-soft border border-zinc-100 overflow-hidden">
        <div class="p-4 border-b border-zinc-200 bg-zinc-50 font-semibold text-zinc-700">
            Entregas Já Assinadas ({{ $assinadas->count() }})
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-50">
                <tr class="text-left">
                    <th class="p-3 border-b border-zinc-200">Servidor</th>
                    <th class="p-3 border-b border-zinc-200">Matrícula</th>
                    <th class="p-3 border-b border-zinc-200">Unidade</th>
                    <th class="p-3 border-b border-zinc-200 w-40">Ações</th>
                </tr>
                </thead>
                <tbody class="[&_tr:nth-child(even)]:bg-zinc-50">
                @forelse($assinadas as $e)
                    <tr class="border-t border-zinc-200">
                        <td class="p-3 font-medium">
                            {{ $e->servidor?->nome }}
                            @if($e->servidor?->funcao?->nome)
                                <div class="text-xs text-zinc-500">{{ $e->servidor?->funcao?->nome }}</div>
                            @endif
                        </td>
                        <td class="p-3">{{ $e->servidor?->matricula }}</td>
                        <td class="p-3">{{ $e->unidade?->nome }}</td>
                        <td class="p-3">
                            <div class="flex items-center gap-2">
                                {{-- PDF de entrega --}}
                                @if($e->pdf_path)
                                    <a href="{{ url($e->pdf_path) }}" target="_blank"
                                       class="inline-flex items-center gap-1 rounded-md border border-der-600 text-der-700 text-sm font-medium px-3 py-1 hover:bg-der-50 transition">
                                        Entrega
                                    </a>
                                @endif

                                {{-- PDF(s) de recusa --}}
                                @foreach($e->recusas as $recusa)
                                    @if($recusa->pdf_path)
                                        <a href="{{ url($recusa->pdf_path) }}" target="_blank"
                                           class="inline-flex items-center gap-1 rounded-md border border-rose-600 text-rose-700 text-sm font-medium px-3 py-1 hover:bg-rose-50 transition">
                                            Recusa
                                        </a>
                                    @endif
                                @endforeach

                                @if(!$e->pdf_path && $e->recusas->isEmpty())
                                    <span class="text-zinc-400 text-xs">Sem documentos</span>
                                @endif
                            </div>
                        </td>


                    </tr>
                @empty
                    <tr><td colspan="4" class="p-8 text-center text-zinc-500">Nenhuma entrega assinada.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Modal de sucesso --}}
    @if ($showModal)
        <div x-cloak x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white w-full max-w-md rounded-2xl p-6 shadow-lg space-y-4 border border-zinc-100">
                <div class="flex items-start gap-3">
                    <div class="mt-1 shrink-0 h-8 w-8 rounded-full bg-der-100 text-der-700 grid place-items-center">✓</div>
                    <div>
                        <h2 class="text-lg font-semibold">Processo concluído</h2>
                        <p class="text-zinc-600">Olá <span class="font-medium">{{ $servidor }}</span>, baixe seus documentos:</p>
                    </div>
                </div>

                @if ($pdfUrl)
                    <div class="rounded-xl border border-zinc-200 p-4">
                        <div class="font-medium mb-2">Comprovante de Entrega</div>
                        <div class="flex justify-center my-3">{!! \QrCode::size(180)->margin(1)->generate($pdfUrl) !!}</div>
                        <a href="{{ $pdfUrl }}" target="_blank"
                           class="block w-full text-center rounded-lg bg-der-600 hover:bg-der-700 text-white px-4 py-2">
                            Abrir PDF de Entrega
                        </a>
                    </div>
                @endif

                @if ($pdfRecusaUrl)
                    <div class="rounded-xl border border-zinc-200 p-4">
                        <div class="font-medium mb-2">Termo de Recusa</div>
                        <div class="flex justify-center my-3">{!! \QrCode::size(180)->margin(1)->generate($pdfRecusaUrl) !!}</div>
                        <a href="{{ $pdfRecusaUrl }}" target="_blank"
                           class="block w-full text-center rounded-lg bg-rose-600 hover:bg-rose-700 text-white px-4 py-2">
                            Abrir PDF de Recusa
                        </a>
                    </div>
                @endif

                <button type="button"
                        class="w-full border border-zinc-300 px-4 py-2 rounded-lg hover:bg-zinc-50"
                        @click="showModal=false">
                    Fechar
                </button>
            </div>
        </div>
    @endif

</div>

{{-- Rodapé institucional --}}
<footer class="no-print mt-auto">
    <div class="h-1 bg-der-600"></div>
    <div class="bg-[#1f2f5c] text-white">
        <div class="max-w-6xl mx-auto px-4 py-4 flex flex-col md:flex-row items-center justify-between gap-3">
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

</body>
</html>
