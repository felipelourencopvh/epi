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
    <style>[x-cloak]{ display:none !important; }</style>
</head>
<body class="bg-zinc-100 text-zinc-900 antialiased">

@php
    $pdfUrl        = session('pdf_url');         // entrega
    $pdfRecusaUrl  = session('pdf_recusa_url');  // recusa (opcional)
    $showModal     = session()->has('confirmado') && ($pdfUrl || $pdfRecusaUrl);
    $servidor      = session('servidor_nome');
@endphp

<div class="max-w-6xl mx-auto p-4 md:p-8" x-data="{ showModal: {{ $showModal ? 'true' : 'false' }} }">

    {{-- Header institucional --}}
    <header class="bg-white rounded-2xl shadow-soft border border-zinc-100 overflow-hidden mb-6">
        <div class="bg-der-600 h-2"></div>
        <div class="p-5 md:p-6">
            <div class="flex flex-col md:flex-row md:items-center gap-3">
                <div>
                    <h1 class="text-xl md:text-2xl font-bold tracking-tight">Terminal de Aceite</h1>
                    <p class="text-sm text-zinc-500">Localize o servidor e finalize o aceite dos EPIs.</p>
                </div>
                <div class="md:ml-auto flex items-center gap-2">
          <span class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700 ring-1 ring-inset ring-zinc-200">
            Pendentes: {{ $entregas->count() }}
          </span>
                </div>
            </div>

            {{-- Busca --}}
            <form method="GET" class="mt-4">
                <div class="relative max-w-xl">
                    <input
                        class="w-full rounded-xl border border-zinc-300 px-4 py-2.5 pr-24 focus:outline-none focus:ring-2 focus:ring-der-200"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Busque por nome ou matrícula..."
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

    {{-- Lista de entregas --}}
    <section class="bg-white rounded-2xl shadow-soft border border-zinc-100 overflow-hidden">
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
                @forelse($entregas as $e)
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
                    <tr class="border-t">
                        <td class="p-8 text-center text-zinc-500" colspan="4">
                            Nenhuma entrega pendente.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Erros de validação --}}
    @if ($errors->any())
        <div class="mt-4 bg-rose-50 text-rose-700 border border-rose-200 p-3 rounded-xl">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Modal de sucesso com QR (só renderiza se tiver URL) --}}
    @if ($showModal)
        <div x-cloak x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white w-full max-w-md rounded-2xl p-6 shadow-lg space-y-4 border border-zinc-100">
                <div class="flex items-start gap-3">
                    <div class="mt-1 shrink-0 h-8 w-8 rounded-full bg-der-100 text-der-700 grid place-items-center">
                        ✓
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold">Processo concluído</h2>
                        <p class="text-zinc-600">Olá <span class="font-medium">{{ $servidor }}</span>, baixe seus documentos:</p>
                    </div>
                </div>

                @if ($pdfUrl)
                    <div class="rounded-xl border border-zinc-200 p-4">
                        <div class="font-medium mb-2">Comprovante de Entrega</div>
                        <div class="flex justify-center my-3">
                            {!! \QrCode::size(180)->margin(1)->generate($pdfUrl) !!}
                        </div>
                        <a href="{{ $pdfUrl }}" target="_blank"
                           class="block w-full text-center rounded-lg bg-der-600 hover:bg-der-700 text-white px-4 py-2">
                            Abrir PDF de Entrega
                        </a>
                    </div>
                @endif

                @if ($pdfRecusaUrl)
                    <div class="rounded-xl border border-zinc-200 p-4">
                        <div class="font-medium mb-2">Termo de Recusa</div>
                        <div class="flex justify-center my-3">
                            {!! \QrCode::size(180)->margin(1)->generate($pdfRecusaUrl) !!}
                        </div>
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
</body>
</html>
