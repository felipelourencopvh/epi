<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Aceite de EPI – Seleção de Itens</title>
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
        [x-cloak]{display:none!important}
        @media print {.no-print{display:none!important}}
    </style>
</head>
<body class="bg-zinc-100 text-zinc-900 antialiased flex flex-col min-h-screen">

@php
    $barraPath = public_path('img/der/barraDeNavegacao.png');
    $logoPath  = public_path('img/der/logoBranca.png');
@endphp

{{-- HEADER INSTITUCIONAL --}}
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
    <div class="max-w-[80rem] w-full mx-auto px-4 sm:px-6 lg:px-8 py-8"
         x-data="aceite({
        itens: @js($entrega->itens->map(fn($it) => [
            'id'    => $it->id,
            'nome'  => $it->epi->nome,
            'ca'    => $it->epi->ca,
            'qtd'   => $it->quantidade,
            'aceito'=> true,
            'motivo'=> '',
        ])->values())
     })">

        {{-- CARTÃO DE TÍTULO --}}
        <header class="bg-white rounded-2xl shadow-soft border border-zinc-100 overflow-hidden mb-6">
            <div class="bg-der-600 h-2"></div>
            <div class="p-5 md:p-6">
                <div class="flex flex-col md:flex-row md:items-center gap-3">
                    <div>
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Aceite de EPI</h1>
                        <p class="text-sm text-zinc-500">Selecione o que será aceito e justifique recusas.</p>
                    </div>
                    <div class="md:ml-auto flex items-center gap-2">
                    <span class="inline-flex items-center gap-1 rounded-full bg-der-50 px-3 py-1 text-xs font-semibold text-der-700 ring-1 ring-inset ring-der-200">
                        Entrega #{{ $entrega->id }}
                    </span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700 ring-1 ring-inset ring-zinc-200">
                        {{ $entrega->unidade?->nome }}
                    </span>
                    </div>
                </div>

                {{-- METADADOS --}}
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-5">
                    <div class="rounded-xl border border-zinc-100 shadow-soft p-4">
                        <div class="text-xs uppercase tracking-wide text-zinc-500">Servidor</div>
                        <div class="font-semibold">{{ $entrega->servidor?->nome ?? '-' }}</div>
                        <div class="text-sm text-zinc-600">Matrícula: {{ $entrega->servidor?->matricula ?? '-' }}</div>
                    </div>
                    <div class="rounded-xl border border-zinc-100 shadow-soft p-4">
                        <div class="text-xs uppercase tracking-wide text-zinc-500">Função</div>
                        <div class="font-semibold">{{ $entrega->servidor?->funcao?->nome ?? '-' }}</div>
                    </div>
                    <div class="rounded-xl border border-zinc-100 shadow-soft p-4">
                        <div class="text-xs uppercase tracking-wide text-zinc-500">Data da Entrega</div>
                        <div class="font-semibold">{{ ($entrega->data_entrega ?? now())->format('d/m/Y') }}</div>
                    </div>
                    <div class="rounded-xl border border-zinc-100 shadow-soft p-4">
                        <div class="text-xs uppercase tracking-wide text-zinc-500">Contagem</div>
                        <div class="flex gap-2 text-sm mt-1">
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700 ring-1 ring-emerald-200">
                            Aceitos <span class="font-semibold" x-text="totAceitos()"></span>
                        </span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-rose-700 ring-1 ring-rose-200">
                            Recusados <span class="font-semibold" x-text="itens.length - totAceitos()"></span>
                        </span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- FORM ÚNICO --}}
        <form method="POST"
              action="{{ route('aceite.processar', $entrega) }}"
              class="bg-white rounded-2xl shadow-soft border border-zinc-100 p-5 md:p-6 space-y-5"
              autocomplete="off"
              @submit="submitting = true">
            @csrf

            {{-- AÇÕES --}}
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold">Itens desta entrega</h2>
                <div class="flex items-center gap-2">
                    <button type="button" class="text-sm px-3 py-1.5 rounded-lg border border-zinc-200 hover:bg-zinc-50"
                            @click="toggleTodos(true)">Marcar todos</button>
                    <button type="button" class="text-sm px-3 py-1.5 rounded-lg border border-zinc-200 hover:bg-zinc-50"
                            @click="toggleTodos(false)">Desmarcar</button>
                    <button type="button" class="text-sm px-3 py-1.5 rounded-lg border border-zinc-200 hover:bg-zinc-50"
                            @click="abrir = !abrir" x-text="abrir ? 'Ocultar' : 'Mostrar'"></button>
                </div>
            </div>

            {{-- LISTA --}}
            <div x-show="abrir" x-cloak>
                <div class="overflow-x-auto rounded-xl border border-zinc-200">
                    <table class="w-full text-sm">
                        <thead class="bg-zinc-50">
                        <tr class="text-left">
                            <th class="px-3 py-2">Aceitar</th>
                            <th class="px-3 py-2">EPI</th>
                            <th class="px-3 py-2">CA</th>
                            <th class="px-3 py-2">Qtd</th>
                            <th class="px-3 py-2 w-1/3">Motivo da recusa (se desmarcar)</th>
                        </tr>
                        </thead>
                        <tbody class="[&_tr:nth-child(even)]:bg-zinc-50">
                        <template x-for="(it, idx) in itens" :key="it.id">
                            <tr class="border-t border-zinc-200 align-top">
                                <td class="px-3 py-3">
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" class="w-5 h-5 rounded border-zinc-300 text-der-600 focus:ring-der-500"
                                               x-model="it.aceito">
                                        <span class="text-xs text-zinc-600" x-text="it.aceito ? 'Aceito' : 'Recusar'"></span>
                                    </label>
                                    <input type="hidden" :name="`accepted[${it.id}]`" value="on" :disabled="!it.aceito">
                                </td>
                                <td class="px-3 py-3" x-text="it.nome"></td>
                                <td class="px-3 py-3" x-text="it.ca"></td>
                                <td class="px-3 py-3" x-text="it.qtd"></td>
                                <td class="px-3 py-3">
                                    <div x-show="!it.aceito" x-cloak class="space-y-1">
                                    <textarea
                                        class="w-full rounded-lg border border-zinc-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-der-200"
                                        rows="2"
                                        placeholder="Descreva o motivo da recusa"
                                        :name="`motivo[${it.id}]`"
                                        x-model="it.motivo"
                                        :required="!it.aceito"
                                        maxlength="1000"
                                    ></textarea>
                                        <div class="text-[11px] text-zinc-500">
                                            <span x-text="(it.motivo || '').length"></span>/1000
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        </tbody>
                    </table>
                </div>
                @error('itens')<p class="text-rose-600 mt-2">{{ $message }}</p>@enderror
            </div>

            {{-- AUTENTICAÇÃO --}}
            <div class="rounded-2xl border border-zinc-100 bg-zinc-50 p-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <input name="matricula" inputmode="numeric" autocomplete="off"
                           autocapitalize="off" autocorrect="off" spellcheck="false"
                           class="rounded-lg border border-zinc-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-der-200"
                           placeholder="Matrícula" required>
                    <input name="senha" type="password" autocomplete="new-password"
                           autocapitalize="off" autocorrect="off" spellcheck="false"
                           class="rounded-lg border border-zinc-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-der-200"
                           placeholder="Senha" required>
                    <div class="flex gap-2">
                        <button class="flex-1 bg-der-600 hover:bg-der-700 text-white px-4 py-2 rounded-lg font-medium transition"
                                :disabled="submitting">
                            <span x-show="!submitting">Finalizar e Gerar Documentos</span>
                            <span x-show="submitting" x-cloak class="inline-flex items-center gap-2 justify-center">
                            <svg class="animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4A4 4 0 004 12z"></path>
                            </svg>
                            Processando…
                        </span>
                        </button>
                        <a href="{{ route('aceite.index') }}"
                           class="no-print inline-flex items-center justify-center px-4 py-2 rounded-lg border border-zinc-300 hover:bg-white">
                            Cancelar
                        </a>
                    </div>
                </div>

                <div class="mt-2 space-y-1">
                    @error('matricula')<p class="text-rose-600 text-sm">{{ $message }}</p>@enderror
                    @error('senha')    <p class="text-rose-600 text-sm">{{ $message }}</p>@enderror
                    @error('auth')     <p class="text-rose-600 text-sm">{{ $message }}</p>@enderror
                </div>
            </div>
        </form>
    </div>
</main>

{{-- RODAPÉ --}}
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
    function aceite(initial){
        return {
            abrir: true,
            submitting: false,
            itens: initial.itens || [],
            toggleTodos(v){ this.itens.forEach(i => { i.aceito = v; if(v){ i.motivo='' } }) },
            totAceitos(){ return this.itens.filter(i => i.aceito).length }
        }
    }
</script>
</body>
</html>
