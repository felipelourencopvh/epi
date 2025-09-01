<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Terminal de Aceite - Entregas</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak]{ display:none !important; }</style>
</head>
<body class="bg-zinc-100">

@php
    $pdfUrl        = session('pdf_url');         // entrega
    $pdfRecusaUrl  = session('pdf_recusa_url');  // recusa (opcional)
    $showModal     = session()->has('confirmado') && ($pdfUrl || $pdfRecusaUrl);
    $servidor      = session('servidor_nome');
@endphp

<div class="max-w-5xl mx-auto p-6" x-data="{ showModal: {{ $showModal ? 'true' : 'false' }} }">
    <h1 class="text-2xl font-semibold mb-6">Terminal de Aceite</h1>

    <form method="GET" class="mb-4">
        <input
            class="w-full md:w-96 rounded border border-zinc-300 px-3 py-2"
            name="q"
            value="{{ request('q') }}"
            placeholder="Busque por nome ou matrícula..."
        />
    </form>

    <div class="bg-white shadow rounded overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50">
            <tr>
                <th class="text-left p-3">Servidor</th>
                <th class="text-left p-3">Matrícula</th>
                <th class="text-left p-3">Unidade</th>
                <th class="text-left p-3 w-1/3">Confirmar</th>
            </tr>
            </thead>
            <tbody>
            @forelse($entregas as $e)
                <tr class="border-t">
                    <td class="p-3 font-medium">{{ $e->servidor?->nome }}</td>
                    <td class="p-3">{{ $e->servidor?->matricula }}</td>
                    <td class="p-3">{{ $e->unidade?->nome }}</td>
                    <td class="p-3">
                        <form action="{{ route('aceite.confirmar', $e) }}" method="POST" class="flex gap-2">
                            @csrf
                            <input name="matricula" class="flex-1 rounded border border-zinc-300 px-3 py-2"
                                   placeholder="Matrícula" required>
                            <input name="senha" type="password" class="flex-1 rounded border border-zinc-300 px-3 py-2"
                                   placeholder="Senha" required>
                            <td class="p-3">
                                <a href="{{ route('aceite.selecionar', $e) }}"
                                   class="inline-block bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded">
                                    Aceitar
                                </a>
                            </td>

                        </form>
                    </td>
                </tr>
            @empty
                <tr class="border-t">
                    <td class="p-6 text-center text-zinc-500" colspan="4">
                        Nenhuma entrega pendente.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{-- Erros de validação --}}
    @if ($errors->any())
        <div class="mt-4 bg-rose-50 text-rose-700 border border-rose-200 p-3 rounded">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li class="">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Modal de sucesso com QR (só renderiza se tiver URL) --}}
    @if ($showModal)
        <div x-cloak x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white w-full max-w-md rounded-lg p-6 shadow-lg space-y-4">
                <h2 class="text-xl font-semibold">Processo concluído</h2>
                <p class="text-zinc-600">Olá <span class="font-medium">{{ $servidor }}</span>, baixe seus documentos:</p>

                @if ($pdfUrl)
                    <div>
                        <h3 class="font-medium mb-2">Comprovante de Entrega</h3>
                        <div class="flex justify-center my-3">
                            {!! \QrCode::size(180)->margin(1)->generate($pdfUrl) !!}
                        </div>
                        <a href="{{ $pdfUrl }}" target="_blank" class="block w-full text-center bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded">Abrir PDF de Entrega</a>
                    </div>
                @endif

                @if ($pdfRecusaUrl)
                    <hr>
                    <div>
                        <h3 class="font-medium mb-2">Termo de Recusa</h3>
                        <div class="flex justify-center my-3">
                            {!! \QrCode::size(180)->margin(1)->generate($pdfRecusaUrl) !!}
                        </div>
                        <a href="{{ $pdfRecusaUrl }}" target="_blank" class="block w-full text-center bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 rounded">Abrir PDF de Recusa</a>
                    </div>
                @endif

                <button type="button" class="w-full border px-4 py-2 rounded" @click="showModal=false">Fechar</button>
            </div>
        </div>
    @endif
</div>
</body>
</html>
