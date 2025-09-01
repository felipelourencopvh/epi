<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Aceite de EPI – Seleção de Itens</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="bg-zinc-100">
<div class="max-w-4xl mx-auto p-6"
     x-data="aceite({
        itens: @js($entrega->itens
            ->map(fn($it) => [
                'id'    => $it->id,
                'nome'  => $it->epi->nome,
                'ca'    => $it->epi->ca,
                'qtd'   => $it->quantidade,
                'aceito'=> true,
                'motivo'=> '',
            ])
            ->values()
        )
     })">


    <h1 class="text-2xl font-semibold mb-2">Aceite de EPI</h1>
    <p class="text-zinc-600 mb-6">
        Servidor: <strong>{{ $entrega->servidor?->nome }}</strong> ({{ $entrega->servidor?->matricula }}) —
        Unidade: <strong>{{ $entrega->unidade?->nome }}</strong>
    </p>

    {{-- FORM ÚNICO --}}
    <form method="POST"
          action="{{ route('aceite.processar', $entrega) }}"
          class="bg-white rounded shadow p-4 space-y-4"
          autocomplete="off"
          @submit="submitting = true">
        @csrf

        {{-- Colapse / lista de itens --}}
        <div class="flex items-center justify-between">
            <h2 class="font-semibold">Itens desta entrega</h2>
            <div class="flex items-center gap-2">
                <button type="button" class="text-sm px-2 py-1 rounded border"
                        @click="toggleTodos(true)">Marcar todos</button>
                <button type="button" class="text-sm px-2 py-1 rounded border"
                        @click="toggleTodos(false)">Desmarcar todos</button>
                <button type="button" class="text-sm px-2 py-1 rounded border"
                        @click="abrir = !abrir" x-text="abrir ? 'Ocultar' : 'Mostrar'"></button>
            </div>
        </div>

        <div x-show="abrir" x-cloak>
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-50">
                <tr>
                    <th class="text-left p-3">Aceitar</th>
                    <th class="text-left p-3">EPI</th>
                    <th class="text-left p-3">CA</th>
                    <th class="text-left p-3">Qtd</th>
                    <th class="text-left p-3 w-1/3">Motivo da recusa (se desmarcar)</th>
                </tr>
                </thead>
                <tbody>
                <template x-for="(it, idx) in itens" :key="it.id">
                    <tr class="border-t">
                        <td class="p-3 align-top">
                            <input type="checkbox" class="w-5 h-5" x-model="it.aceito">

                            <input type="hidden"
                                   :name="`accepted[${it.id}]`"
                                   value="on"
                                   :disabled="!it.aceito">
                        </td>

                        <td class="p-3 align-top" x-text="it.nome"></td>
                        <td class="p-3 align-top" x-text="it.ca"></td>
                        <td class="p-3 align-top" x-text="it.qtd"></td>
                        <td class="p-3">
                            <textarea x-show="!it.aceito" x-cloak
                                      class="w-full rounded border px-3 py-2"
                                      rows="2"
                                      placeholder="Descreva o motivo da recusa"
                                      :name="`motivo[${it.id}]`"
                                      x-model="it.motivo"></textarea>
                        </td>
                    </tr>
                </template>
                </tbody>
            </table>
            @error('itens')<p class="text-rose-600 mt-2">{{ $message }}</p>@enderror
        </div>

        {{-- Autenticação (no mesmo POST) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <input name="matricula"
                   inputmode="numeric"
                   autocomplete="off"
                   autocapitalize="off" autocorrect="off" spellcheck="false"
                   class="rounded border px-3 py-2" placeholder="Matrícula" required>
            <input name="senha" type="password"
                   autocomplete="new-password"
                   autocapitalize="off" autocorrect="off" spellcheck="false"
                   class="rounded border px-3 py-2" placeholder="Senha" required>
            <button class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded"
                    :disabled="submitting">
                Finalizar e Gerar Documentos
            </button>
        </div>
        @error('matricula')<p class="text-rose-600 mt-2">{{ $message }}</p>@enderror
        @error('senha')    <p class="text-rose-600 mt-2">{{ $message }}</p>@enderror
        @error('auth')     <p class="text-rose-600 mt-2">{{ $message }}</p>@enderror

        <div>
            <a href="{{ route('aceite.index') }}" class="mt-2 inline-block px-4 py-2 rounded border">Cancelar</a>
        </div>
    </form>
</div>

<script>
    function aceite(initial){
        return {
            abrir: true,
            submitting: false,
            itens: initial.itens || [],
            toggleTodos(v){ this.itens.forEach(i => i.aceito = v) }
        }
    }
</script>
</body>
</html>
