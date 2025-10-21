<?php

namespace App\Http\Controllers;

use App\Models\Entrega;
use App\Models\EntregaRecusa;
use App\Models\Estoque;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Services\ComprovanteService;

class PublicEntregaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        // 🔹 Entregas pendentes
        $pendentes = Entrega::query()
            ->with(['servidor', 'unidade'])
            ->where('termo_assinado', false)
            ->when($q !== '', function ($qry) use ($q) {
                $qry->whereHas('servidor', function ($qq) use ($q) {
                    $qq->where('nome', 'like', "%{$q}%")
                        ->orWhere('matricula', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('created_at')
            ->get();

        // 🔹 Entregas assinadas (com recusa opcional)
        $assinadas = Entrega::query()
            ->with(['servidor', 'unidade', 'recusas']) // 👈 incluí as recusas aqui
            ->where('termo_assinado', true)
            ->when($q !== '', function ($qry) use ($q) {
                $qry->whereHas('servidor', function ($qq) use ($q) {
                    $qq->where('nome', 'like', "%{$q}%")
                        ->orWhere('matricula', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('created_at')
            ->get();

        return view('aceite.index', compact('pendentes', 'assinadas'));
    }


    /** Tela de seleção de itens */
    public function selecionar(Request $request, Entrega $entrega)
    {
        abort_if($entrega->termo_assinado, 403, 'Entrega já assinada.');
        $entrega->load(['servidor.funcao', 'unidade', 'itens.epi']);
        return view('aceite.selecionar', compact('entrega'));
    }

    /** Autentica matrícula/senha e redireciona */
    public function autenticar(Request $request, Entrega $entrega)
    {
        $data = $request->validate([
            'matricula' => ['required'],
            'senha'     => ['required'],
        ]);

        $usr = User::where('matricula', $data['matricula'])->first();
        if (!$usr || !$entrega->servidor || $entrega->servidor->user_id !== $usr->id) {
            return back()->withErrors(['matricula' => 'Matrícula não corresponde ao servidor.']);
        }
        if (!Hash::check($data['senha'], $usr->password)) {
            return back()->withErrors(['senha' => 'Senha inválida.']);
        }

        session(['aceite_user_id' => $usr->id]);
        return redirect()->route('aceite.selecionar', $entrega);
    }

    /** Processa o aceite (gera PDFs, baixa estoque etc.) */
    public function processar(Request $request, Entrega $entrega)
    {
        abort_if($entrega->termo_assinado, 403, 'Entrega já assinada.');

        $cred = $request->validate([
            'matricula' => ['required'],
            'senha'     => ['required'],
        ]);

        $usr = User::where('matricula', $cred['matricula'])->first();
        if (!$usr || !$entrega->servidor || $entrega->servidor->user_id !== $usr->id) {
            return back()->withErrors(['matricula' => 'Matrícula não corresponde ao servidor.'])->withInput();
        }
        if (!Hash::check($cred['senha'], $usr->password)) {
            return back()->withErrors(['senha' => 'Senha inválida.'])->withInput();
        }
        $assinanteId = $usr->id;

        $payload = $request->validate([
            'accepted'   => ['array'],
            'accepted.*' => ['nullable'],
            'motivo'     => ['array'],
            'motivo.*'   => ['nullable', 'string', 'max:1000'],
        ]);

        $acceptedIds = array_keys($payload['accepted'] ?? []);
        $motivos     = $payload['motivo'] ?? [];

        $entrega->load(['itens.epi', 'servidor.funcao', 'unidade', 'responsavel']);
        $itensAceitos = [];
        $itensRecusados = [];

        foreach ($entrega->itens as $it) {
            if (in_array($it->id, $acceptedIds, true)) {
                $itensAceitos[] = $it;
            } else {
                $m = trim((string) ($motivos[$it->id] ?? ''));
                if ($m === '') {
                    return back()->withErrors(["motivo.{$it->id}" => 'Informe o motivo da recusa.'])->withInput();
                }
                $itensRecusados[] = [$it, $m];
            }
        }

        if (empty($itensAceitos) && empty($itensRecusados)) {
            return back()->withErrors(['itens' => 'Selecione ao menos um item para aceitar ou recusar.']);
        }

        [$pdfEntregaUrl, $pdfRecusaUrl] = [null, null];

        DB::transaction(function () use ($entrega, $assinanteId, $itensAceitos, $itensRecusados, &$pdfEntregaUrl, &$pdfRecusaUrl) {

            // 🔹 Baixa de estoque dos aceitos
            foreach ($itensAceitos as $it) {
                $estoque = Estoque::firstOrCreate(
                    ['unidade_id' => $entrega->unidade_id, 'epi_id' => $it->epi_id],
                    ['qtd_atual' => 0, 'qtd_minima' => 0]
                );
                if ($estoque->qtd_atual < $it->quantidade) {
                    abort(422, "Estoque insuficiente para {$it->epi->nome}.");
                }
                $estoque->decrement('qtd_atual', $it->quantidade);
            }

            // 🔹 PDF de entrega
            if (!empty($itensAceitos)) {
                $itens = collect($itensAceitos)->map(fn($it) => [
                    'ca' => $it->epi->ca,
                    'nome' => $it->epi->nome,
                    'qtd' => $it->quantidade,
                    'tipo' => $it->epi->unidade_medida,
                    'mer' => $it->mer,
                    'data' => $entrega->data_entrega ?? now(),
                ])->values()->all();

                $payloadEntrega = [
                    'cabecalho' => [
                        'org' => 'GOVERNO DO ESTADO DE RONDÔNIA',
                        'secretaria' => 'Departamento Estadual de Estradas de Rodagem e Transportes - DER',
                        'titulo' => 'FICHA DE CAUTELA E ENTREGA DE EPI',
                        'subtitulo' => 'COMPROVANTE DE ENTREGA DE EPI',
                    ],
                    'servidor' => [
                        'nome' => $entrega->servidor?->nome,
                        'matricula' => $entrega->servidor?->matricula,
                        'cargo' => $entrega->servidor?->funcao?->nome,
                    ],
                    'unidade' => ['nome' => $entrega->unidade?->nome],
                    'responsavel' => [
                        'nome' => $entrega->responsavel?->name,
                        'cargo' => 'Responsável pela Entrega',
                    ],
                    'itens' => $itens,
                    'assinaturas' => [
                        [
                            'nome' => $entrega->servidor?->nome,
                            'cargo' => $entrega->servidor?->funcao?->nome ?? 'Servidor',
                            'data' => now(),
                            'sistema' => 'SGE-EPIs',
                        ],
                        [
                            'nome' => $entrega->responsavel?->name ?? 'Responsável pela Entrega',
                            'cargo' => 'Responsável pela Entrega',
                            'data' => now(),
                            'sistema' => 'SGE-EPIs',
                        ],
                    ],
                ];

                $out = ComprovanteService::gerar('ENTREGA', $payloadEntrega);
                $entrega->update([
                    'termo_assinado' => true,
                    'assinante_user_id' => $assinanteId,
                    'assinada_em' => now(),
                    'hash_token' => $out['hash'],
                    'pdf_path' => $out['path'],
                ]);

                $pdfEntregaUrl = url($out['path']);
            }

            // 🔹 PDF de recusa (opcional)
            if (!empty($itensRecusados)) {
                $itens = collect($itensRecusados)->map(function ($pair) {
                    [$it, $motivo] = $pair;
                    return [
                        'ca' => $it->epi->ca,
                        'nome' => $it->epi->nome,
                        'qtd' => $it->quantidade,
                        'motivo' => $motivo,
                    ];
                })->values()->all();

                $payloadRecusa = [
                    'cabecalho' => [
                        'org' => 'GOVERNO DO ESTADO DE RONDÔNIA',
                        'secretaria' => 'Departamento Estadual de Estradas de Rodagem e Transportes - DER',
                        'titulo' => 'TERMO DE RECUSA',
                        'subtitulo' => 'Gerenciamento de EPI por Função',
                    ],
                    'servidor' => [
                        'nome' => $entrega->servidor?->nome,
                        'matricula' => $entrega->servidor?->matricula,
                        'cargo' => $entrega->servidor?->funcao?->nome,
                    ],
                    'unidade' => ['nome' => $entrega->unidade?->nome],
                    'itens' => $itens,
                    'assinaturas' => [
                        [
                            'nome' => $entrega->servidor?->nome,
                            'cargo' => $entrega->servidor?->funcao?->nome ?? 'Servidor',
                            'data' => now(),
                            'sistema' => 'SGE-EPIs',
                        ],
                    ],
                ];

                $outR = ComprovanteService::gerar('RECUSA', $payloadRecusa);
                $pdfRecusaUrl = url($outR['path']);

                foreach ($itensRecusados as [$it, $motivo]) {
                    EntregaRecusa::create([
                        'entrega_id' => $entrega->id,
                        'entrega_item_id' => $it->id,
                        'motivo' => $motivo,
                        'assinado' => true,
                        'assinante_user_id' => $assinanteId,
                        'assinada_em' => now(),
                        'hash_token' => $outR['hash'],
                        'pdf_path' => $outR['path'],
                    ]);
                }
            }
        });

        return redirect()
            ->route('aceite.index')
            ->with('confirmado', true)
            ->with('servidor_nome', $entrega->servidor?->nome)
            ->with('pdf_url', $pdfEntregaUrl)
            ->with('pdf_recusa_url', $pdfRecusaUrl);
    }
    private function urlValidacao(string $tipo, string $hash): string
    {
        return route('doc.validar', ['tipo' => $tipo, 'hash' => $hash]);
    }

    public function validarDocumento(string $tipo, string $hash)
    {
        $tipo = strtolower($tipo);

        if ($tipo === 'entrega') {
            $entrega = Entrega::query()
                ->with(['servidor.funcao', 'unidade', 'responsavel', 'itens.epi'])
                ->where('hash_token', $hash)
                ->first();
            abort_if(!$entrega, 404);

            // número amigável de documento (ajuste como preferir)
            $numeroDocumento = sprintf('ENT-%06d/%s', $entrega->id, $entrega->created_at?->format('Y') ?? date('Y'));

            return view('validacao.documento', [
                'tipo'            => 'ENTREGA',
                'numero'          => $numeroDocumento,
                'hash'            => $hash,
                'entidade'        => 'COMPROVANTE DE ENTREGA DE EPI',
                'data_emissao'    => $entrega->assinada_em ?? $entrega->created_at,
                'servidor'        => $entrega->servidor,
                'unidade'         => $entrega->unidade,
                'responsavel'     => $entrega->responsavel,
                'assinante'       => $entrega->servidor, // quem assinou (servidor)
                'itens'           => $entrega->itens,    // aceitos
                'pdf'             => $entrega->pdf_path ? url($entrega->pdf_path) : null,
            ]);
        }

        if ($tipo === 'recusa') {
            // várias recusas podem compartilhar o mesmo hash; buscamos o conjunto
            $recusas = EntregaRecusa::query()
                ->with(['entrega.servidor.funcao', 'entrega.unidade', 'entrega.responsavel', 'item.epi'])
                ->where('hash_token', $hash)
                ->get();
            abort_if($recusas->isEmpty(), 404);

            $entrega = $recusas->first()->entrega;
            $numeroDocumento = sprintf('REC-%06d/%s', $entrega->id, $entrega->created_at?->format('Y') ?? date('Y'));

            return view('validacao.documento', [
                'tipo'            => 'RECUSA',
                'numero'          => $numeroDocumento,
                'hash'            => $hash,
                'entidade'        => 'TERMO DE RECUSA DE EPI',
                'data_emissao'    => $recusas->first()->assinada_em ?? $entrega->created_at,
                'servidor'        => $entrega->servidor,
                'unidade'         => $entrega->unidade,
                'responsavel'     => $entrega->responsavel,
                'assinante'       => $recusas->first()->assinante_user_id ? $entrega->servidor : null,
                'itens'           => $recusas, // itens recusados + motivo
                'pdf'             => $recusas->first()->pdf_path ? url($recusas->first()->pdf_path) : null,
            ]);
        }

        abort(404);
    }

}
