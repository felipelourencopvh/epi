<?php

namespace App\Http\Controllers;

use App\Models\Entrega;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicEntregaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $entregas = Entrega::query()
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

        return view('aceite.index', compact('entregas'));
    }

    public function confirmar(Request $request, Entrega $entrega)
    {
        $request->validate([
            'matricula' => ['required'],
            'senha'     => ['required'],
        ]);

        if ($entrega->termo_assinado) {
            return back()->withErrors(['matricula' => 'Esta entrega já foi confirmada.']);
        }


        $usr = User::where('matricula', $request->matricula)->first();
        if (!$usr || ($entrega->servidor?->user_id !== $usr->id)) {
            return back()->withErrors(['matricula' => 'Matrícula não corresponde ao servidor desta entrega.']);
        }
        if (!Hash::check($request->senha, $usr->password)) {
            return back()->withErrors(['senha' => 'Senha inválida.']);
        }

        // baixa de estoque + gera PDF + marca entrega
        DB::transaction(function () use ($entrega, $usr) {
            foreach ($entrega->itens()->with('epi')->get() as $it) {
                $estoque = \App\Models\Estoque::firstOrCreate(
                    ['unidade_id' => $entrega->unidade_id, 'epi_id' => $it->epi_id],
                    ['qtd_atual' => 0, 'qtd_minima' => 0]
                );
                if ($estoque->qtd_atual < $it->quantidade) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'matricula' => "Estoque insuficiente para {$it->epi->nome}.",
                    ]);
                }
                $estoque->decrement('qtd_atual', $it->quantidade);
            }

            // monta payload do PDF
            $itens = $entrega->itens()->with('epi')->get()->map(fn ($it) => [
                'ca'   => $it->epi->ca,
                'nome' => $it->epi->nome,
                'qtd'  => $it->quantidade,
                'tipo' => $it->epi->unidade_medida,
            ])->toArray();

            $payload = [
                'cabecalho' => [
                    'org'        => 'GOVERNO DO ESTADO DE RONDÔNIA',
                    'secretaria' => 'Departamento Estadual de Estradas de Rodagem e Transportes - DER',
                    'titulo'     => 'RELATÓRIO',
                    'subtitulo'  => 'COMPROVANTE DE ENTREGA DE EPI',
                ],
                'servidor' => [
                    'nome'      => $entrega->servidor?->nome,
                    'matricula' => $entrega->servidor?->matricula,
                    'cargo'     => $entrega->servidor?->funcao?->nome,
                ],
                'unidade' => ['nome' => $entrega->unidade?->nome],
                'itens'   => $itens,
                'assinaturas' => [
                    [
                        'nome'   => $entrega->servidor?->nome,
                        'cargo'  => $entrega->servidor?->funcao?->nome ?? 'Servidor',
                        'data'   => now(),
                        'sistema'=> 'Sistema de Gestão de EPIs (SGE-EPIs)',
                    ],
                    [
                        'nome'   => $entrega->responsavel?->name ?? 'Responsável pela Entrega',
                        'cargo'  => 'Responsável pela Entrega',
                        'data'   => now(),
                        'sistema'=> 'Sistema de Gestão de EPIs (SGE-EPIs)',
                    ],
                ],
            ];

            $out = \App\Services\ComprovanteService::gerar('ENTREGA', $payload);

            $entrega->update([
                'termo_assinado'    => true,
                'assinante_user_id' => $usr->id,
                'assinada_em'       => now(),
                'hash_token'        => $out['hash'],
                'pdf_path'          => $out['path'],
            ]);
        });

        $path = $entrega->pdf_path;

        if (Str::startsWith($path, ['http://', 'https://'])) {
            $pdfUrl = $path;
        } else {
            $p = ltrim($path, '/');
            if (Str::startsWith($p, 'storage/')) {
                $pdfUrl = url('/' . $p);
            } else {
                $pdfUrl = url(Storage::url($p)); // -> "/storage/comprovantes/..."
            }
        }

        return redirect()
            ->route('aceite.index')
            ->with('confirmado', true)
            ->with('pdf_url', $pdfUrl)
            ->with('servidor_nome', $entrega->servidor?->nome);
    }
}
