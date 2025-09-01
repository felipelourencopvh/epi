<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EntregaResource\Pages;
use App\Models\Entrega;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Services\ComprovanteService;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Get;
use Filament\Forms\Set;
use App\Models\Epi;
use App\Models\Servidor;
use App\Models\Funcao;
use App\Models\EntregaRecusa;
use App\Models\Estoque;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Placeholder;
use Filament\Tables\Columns\ViewColumn;




class EntregaResource extends Resource
{
    protected static ?string $model = Entrega::class;

    protected static ?string $navigationGroup = 'Atendimento ao Servidor';
    protected static ?string $navigationIcon = 'heroicon-o-hand-thumb-up';

    public static function form(Form $form): Form
    {
        $user           = auth()->user();
        $ids            = $user->allowedUnidadeIds();
        $defaultUnidade = $user->defaultUnidadeId();
        $isSede         = $user->isAdmin() || $user->isCentral();

        return $form->schema([

            // 1) UNIDADE primeiro
            Forms\Components\Select::make('unidade_id')
                ->label('Unidade')
                ->options(fn () => \App\Models\Unidade::query()
                    ->whereIn('id', $ids)->orderBy('nome')->pluck('nome', 'id'))
                ->default($defaultUnidade)
                ->disabled(! $isSede)
                ->searchable()
                ->required()
                ->reactive()
                ->dehydrated(true) // ✅ garante que vai para o payload mesmo desabilitado
                ->afterStateHydrated(function ($state, Set $set) use ($defaultUnidade) {
                    if (blank($state)) {
                        $set('unidade_id', $defaultUnidade); // ✅ garante valor no create
                    }
                })
                ->afterStateUpdated(fn (Set $set) => $set('servidor_id', null)),


        // 2) SERVIDOR filtrado pela unidade escolhida
            Forms\Components\Select::make('servidor_id')
                ->label('Servidor')
                ->options(function (Get $get) use ($isSede, $defaultUnidade) {
                    $unidadeId = $get('unidade_id') ?: ($isSede ? null : $defaultUnidade);
                    return Servidor::query()
                        ->when($unidadeId, fn ($q) => $q->where('unidade_id', $unidadeId))
                        ->orderBy('nome')
                        ->pluck('nome', 'id');
                })
                ->searchable()
                ->required()
                ->reactive()
                // ao trocar o servidor, podemos (opcional) alinhar a unidade pela do servidor
                ->afterStateUpdated(function ($state, Set $set, Get $get) use ($isSede) {
                    if ($state && $isSede) {
                        $srv = Servidor::find($state);
                        if ($srv && $get('unidade_id') !== $srv->unidade_id) {
                            $set('unidade_id', $srv->unidade_id);
                        }
                    }
                }),

            Forms\Components\Select::make('responsavel_id')
                ->relationship('responsavel', 'name')
                ->default(fn () => Auth::id())
                ->searchable(),

            Forms\Components\DateTimePicker::make('data_entrega')->default(now()),
            Forms\Components\Toggle::make('termo_assinado')->label('Termo assinado?')->default(false),

            // 3) ITENS: EPI restrito à FUNÇÃO do servidor
            Forms\Components\Repeater::make('itens')
                ->relationship()
                ->grid(3)
                ->minItems(1)
                ->columnSpanFull()
                ->schema([
                    Forms\Components\Select::make('epi_id')
                        ->label('EPI')
                        ->options(function (Get $get) {
                            // Unidade (acima no formulário) e Servidor (para filtrar pela função)
                            $unidadeId  = $get('../../unidade_id') ?? $get('unidade_id');
                            $servidorId = $get('../../servidor_id') ?? $get('servidor_id');
                            if (!$unidadeId || !$servidorId) return [];

                            $servidor = \App\Models\Servidor::with('funcao')->find($servidorId);
                            $funcaoId = $servidor?->funcao?->id;
                            if (!$funcaoId) return [];

                            // EPIs permitidos para a função + estoque dessa unidade
                            return \App\Models\Epi::query()
                                ->whereHas('funcoes', fn($q) => $q->where('funcoes.id', $funcaoId))
                                ->leftJoin('estoques as es', function ($j) use ($unidadeId) {
                                    $j->on('es.epi_id', '=', 'epis.id')
                                        ->where('es.unidade_id', '=', $unidadeId);
                                })
                                ->select('epis.id', 'epis.nome', \DB::raw('COALESCE(es.qtd_atual,0) as estoque'))
                                ->whereRaw('COALESCE(es.qtd_atual,0) > 0')          // <- só lista com estoque
                                ->orderBy('epis.nome')
                                ->get()
                                ->mapWithKeys(fn($e) => [$e->id => "{$e->nome} (Estoque: {$e->estoque})"])
                                ->toArray();
                        })
                        ->searchable()
                        ->required()
                        ->reactive()
                        // preencher CA e estoque ao carregar/alterar
                        ->afterStateHydrated(function ($state, Set $set, Get $get) {
                            if ($state) {
                                $set('ca', \App\Models\Epi::find($state)?->ca);
                                $unidadeId = $get('../../unidade_id') ?? $get('unidade_id');
                                $qtd = Estoque::where('unidade_id', $unidadeId)
                                    ->where('epi_id', $state)
                                    ->value('qtd_atual') ?? 0;
                                $set('estoque_atual', $qtd);
                            }
                        })
                        ->afterStateUpdated(function ($state, Set $set, Get $get) {
                            $set('ca', \App\Models\Epi::find($state)?->ca);
                            $unidadeId = $get('../../unidade_id') ?? $get('unidade_id');
                            $qtd = Estoque::where('unidade_id', $unidadeId)
                                ->where('epi_id', $state)
                                ->value('qtd_atual') ?? 0;
                            $set('estoque_atual', $qtd);
                        }),

                    // Mostrador do estoque (somente leitura)
                    Placeholder::make('estoque_info')
                        ->label('Estoque atual')
                        ->content(fn (Get $get) => ($get('estoque_atual') ?? 0) . ' un.')
                        ->columnSpan(1),

                    // Campo oculto para usarmos o valor em validações
                    Forms\Components\Hidden::make('estoque_atual'),

                    Forms\Components\TextInput::make('quantidade')
                        ->numeric()
                        ->minValue(1)
                        ->required()
                        ->helperText(fn (Get $get) => 'Estoque disponível: ' . (int) ($get('estoque_atual') ?? 0))
                        ->maxValue(fn (Get $get) => (int) ($get('estoque_atual') ?? 0) ?: 1), // evita passar do estoque

                    Forms\Components\Select::make('mer')->label('Motivo (MER)')->options([
                        'PRIMEIRA_ENTREGA' => 'Primeira entrega',
                        'DANO_JUSTIFICADO' => 'Dano justificado',
                        'DANO_PROPRIO'     => 'Dano/mau uso/perda',
                        'DEVOLUCAO'        => 'Devolução/Desligamento',
                    ]),

                    Forms\Components\TextInput::make('ca')
                        ->label('CA')
                        ->maxLength(50)
                        ->readOnly()
                        ->dehydrated(true),

                    Forms\Components\DatePicker::make('data_devolucao')->label('Devolução (se houver)'),
                ]),
        ])->columns(2);
    }


    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('servidor.nome')->label('Servidor')->searchable(),
                Tables\Columns\TextColumn::make('servidor.matricula')->label('Matrícula')->searchable(),

                Tables\Columns\TextColumn::make('unidade.nome')->label('Unidade'),
            //    Tables\Columns\TextColumn::make('responsavel.name')->label('Responsável'),
                Tables\Columns\TextColumn::make('data_entrega')->since(),
                Tables\Columns\IconColumn::make('termo_assinado')->label('Termo')->boolean(),
//                Tables\Columns\TextColumn::make('pdf_path')
//                    ->label('PDF')
//                    ->formatStateUsing(fn (?string $state) => $state ? 'Abrir PDF' : '-')
//                    ->url(fn (\App\Models\Entrega $record): ?string => $record->pdf_path ? url($record->pdf_path) : null, true)
//                    ->openUrlInNewTab(),
                //    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('Comprovantes')
                    ->label('PDFs')
                    ->html()
                    ->state(function (\App\Models\Entrega $record) {
                        $btn = fn(string $href, string $label, string $color) =>
                            '<a href="'.e($href).'"
                    target="_blank"
                    class="inline-flex items-center rounded-md '.$color.' px-3 py-1.5 text-xs font-medium text-white hover:opacity-90 focus:outline-none">
                    '.$label.'
                 </a>';

                        $pieces = [];

                        if ($record->pdf_path) {
                            $pieces[] = $btn(url($record->pdf_path), 'Entrega', 'bg-indigo-600');
                        }

                        $recusa = $record->recusas()->orderByDesc('id')->first();
                        if ($recusa?->pdf_path) {
                            $pieces[] = $btn(url($recusa->pdf_path), 'Recusa', 'bg-rose-600');
                        }

                        return $pieces
                            ? '<div class="flex gap-2">'.implode('', $pieces).'</div>'
                            : '—';
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('confirmar')
                    ->label('Confirmar Recebimento')
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->visible(fn (Entrega $record) => !$record->termo_assinado)
                    ->modalHeading('Assinatura, seleção de itens e recusa')
                    ->form(function (Entrega $record) {
                        // carregamos os itens com o EPI (nome/CA) para montar a UI por item
                        $record->loadMissing(['itens.epi', 'servidor.funcao', 'unidade']);

                        $schema = [
                            Forms\Components\TextInput::make('matricula')
                                ->required()
                                ->label('Matrícula do funcionário'),
                            Forms\Components\TextInput::make('senha')
                                ->password()
                                ->required()
                                ->label('Senha'),
                            Section::make('Itens desta entrega')
                                ->description('Desmarque o que NÃO deseja receber; informe o motivo da recusa.')
                                ->schema(
                                    collect($record->itens)->map(function ($it) {
                                        $id   = $it->id;
                                        $rot  = "{$it->epi->nome} — CA {$it->epi->ca} — Quant.: {$it->quantidade}";
                                        $aceitoField = "it_{$id}_aceito";
                                        $motivoField = "it_{$id}_motivo";

                                        return Forms\Components\Grid::make()
                                            ->columns(6)
                                            ->schema([
                                                // ✅ precisa estar "live" (ou reactive) para atualizar a visibilidade do textarea
                                                Toggle::make($aceitoField)
                                                    ->label($rot)
                                                    ->default(true)
                                                    ->inline(false)
                                                    ->live() // <— ESSENCIAL (pode usar ->reactive() se preferir)
                                                    ->columnSpan(2),

                                                Textarea::make($motivoField)
                                                    ->label('Motivo da recusa')
                                                    ->rows(2)
                                                    ->placeholder('Descreva o motivo...')
                                                    // só aparece quando NÃO aceita
                                                    ->visible(fn (Get $get) => $get($aceitoField) === false)
                                                    // só envia valor quando visível (recusado)
                                                    ->dehydrated(fn (Get $get) => $get($aceitoField) === false)
                                                    // só exige quando recusado
                                                    ->required(fn (Get $get) => $get($aceitoField) === false)
                                                    ->columnSpan(4),
                                            ]);
                                    })->all()
                                )
                                ->collapsed(false)
                                ->compact(),
                        ];

                        return $schema;
                    })
                    ->action(function (Entrega $record, array $data) {
                        // 1) autenticar matrícula/senha
                        $usr = User::where('matricula', $data['matricula'] ?? null)->first();
                        if (!$usr || !$record->servidor || $record->servidor->user_id !== $usr->id) {
                            abort(403, 'Matrícula não corresponde ao servidor desta entrega.');
                        }
                        if (!Hash::check($data['senha'] ?? '', $usr->password)) {
                            abort(403, 'Senha inválida.');
                        }

                        $record->loadMissing(['itens.epi', 'servidor.funcao', 'unidade', 'responsavel']);

                        // 2) separar aceitos x recusados + checar motivos obrigatórios
                        $aceitos   = [];
                        $recusados = []; // cada entrada: ['item' => $it, 'motivo' => '...']

                        foreach ($record->itens as $it) {
                            $id          = $it->id;
                            $aceitoField = "it_{$id}_aceito";
                            $motivoField = "it_{$id}_motivo";
                            $aceitou     = array_key_exists($aceitoField, $data) ? (bool) $data[$aceitoField] : true;

                            if ($aceitou) {
                                $aceitos[] = $it;
                            } else {
                                $motivo = trim((string) ($data[$motivoField] ?? ''));
                                if ($motivo === '') {
                                    abort(422, "Informe o motivo da recusa para o item: {$it->epi->nome} (CA {$it->epi->ca}).");
                                }
                                $recusados[] = ['item' => $it, 'motivo' => $motivo];
                            }
                        }

                        if (empty($aceitos) && empty($recusados)) {
                            abort(422, 'Selecione ao menos um item para aceitar ou recusar.');
                        }

                        $pdfEntregaUrl = null;
                        $pdfRecusaUrl  = null;

                        \DB::transaction(function () use ($record, $usr, $aceitos, $recusados, &$pdfEntregaUrl, &$pdfRecusaUrl) {
                            // 3) baixa de estoque somente dos aceitos
                            foreach ($aceitos as $it) {
                                $estoque = Estoque::firstOrCreate(
                                    ['unidade_id' => $record->unidade_id, 'epi_id' => $it->epi_id],
                                    ['qtd_atual' => 0, 'qtd_minima' => 0]
                                );
                                if ($estoque->qtd_atual < $it->quantidade) {
                                    abort(422, "Estoque insuficiente para {$it->epi->nome}.");
                                }
                                $estoque->decrement('qtd_atual', $it->quantidade);
                            }

                            // 4) PDF de ENTREGA (somente aceitos)
                            if (!empty($aceitos)) {
                                $itensEntrega = collect($aceitos)->map(fn($it) => [
                                    'ca'   => $it->epi->ca,
                                    'nome' => $it->epi->nome,
                                    'qtd'  => $it->quantidade,
                                    'tipo' => $it->epi->unidade_medida,
                                    'mer'  => $it->mer,
                                    'data' => $record->data_entrega ?? now(),
                                ])->values()->all();

                                $payloadEntrega = [
                                    'cabecalho' => [
                                        'org'        => 'GOVERNO DO ESTADO DE RONDÔNIA',
                                        'secretaria' => 'Departamento Estadual de Estradas de Rodagem e Transportes - DER',
                                        'titulo'     => 'FICHA DE CAUTELA E ENTREGA DE EPI',
                                        'subtitulo'  => 'COMPROVANTE DE ENTREGA DE EPI',
                                    ],
                                    'servidor' => [
                                        'nome'      => $record->servidor?->nome,
                                        'matricula' => $record->servidor?->matricula,
                                        'cargo'     => $record->servidor?->funcao?->nome,
                                        'admissao'        => optional($record->servidor?->admissao)->format('d/m/Y')
                                            ?? (filled($record->servidor?->admissao ?? null) ? \Illuminate\Support\Carbon::parse($record->servidor->admissao)->format('d/m/Y') : '-'),
                                        'demissao'        => optional($record->servidor?->demissao)->format('d/m/Y')
                                            ?? (filled($record->servidor?->demissao ?? null) ? \Illuminate\Support\Carbon::parse($record->servidor->demissao)->format('d/m/Y') : '-'),
                                        'mudanca_funcao'  => $record->servidor?->mudanca_funcao ?? '-',
                                        'mudanca_data'    => optional($record->servidor?->mudanca_data)->format('d/m/Y')
                                            ?? (filled($record->servidor?->mudanca_data ?? null) ? \Illuminate\Support\Carbon::parse($record->servidor->mudanca_data)->format('d/m/Y') : '-'),
                                    ],
                                    'unidade' => ['nome' => $record->unidade?->nome],
                                    'itens'   => $itensEntrega,
                                    'assinaturas' => [
                                        [
                                            'nome'   => $record->servidor?->nome,
                                            'cargo'  => $record->servidor?->funcao?->nome ?? 'Servidor',
                                            'data'   => now(),
                                            'sistema'=> 'SGE-EPIs',
                                        ],
                                        [
                                            'nome'   => $record->responsavel?->name ?? 'Responsável pela Entrega',
                                            'cargo'  => 'Responsável pela Entrega',
                                            'data'   => now(),
                                            'sistema'=> 'SGE-EPIs',
                                        ],
                                    ],
                                ];

                                $out = ComprovanteService::gerar('ENTREGA', $payloadEntrega);

                                // marcar entrega como assinada (se houve aceitos)
                                $record->update([
                                    'termo_assinado'    => true,
                                    'assinante_user_id' => $usr->id,
                                    'assinada_em'       => now(),
                                    'hash_token'        => $out['hash'],
                                    'pdf_path'          => $out['path'],
                                ]);

                                $pdfEntregaUrl = url($out['path']);
                            }

                            // 5) PDF de RECUSA + registros
                            if (!empty($recusados)) {
                                $itensRecusa = collect($recusados)->map(fn($r) => [
                                    'ca'     => $r['item']->epi->ca,
                                    'nome'   => $r['item']->epi->nome,
                                    'qtd'    => $r['item']->quantidade,
                                    'motivo' => $r['motivo'],
                                ])->values()->all();

                                $payloadRecusa = [
                                    'cabecalho' => [
                                        'org'        => 'GOVERNO DO ESTADO DE RONDÔNIA',
                                        'secretaria' => 'Departamento Estadual de Estradas de Rodagem e Transportes - DER',
                                        'titulo'     => 'TERMO DE RECUSA',
                                        'subtitulo'  => 'Gerenciamento de EPI por Função',
                                    ],
                                    'servidor' => [
                                        'nome'      => $record->servidor?->nome,
                                        'matricula' => $record->servidor?->matricula,
                                        'cargo'     => $record->servidor?->funcao?->nome,
                                    ],
                                    'unidade' => ['nome' => $record->unidade?->nome],
                                    'itens'   => $itensRecusa,
                                    'assinaturas' => [
                                        [
                                            'nome'   => $record->servidor?->nome,
                                            'cargo'  => $record->servidor?->funcao?->nome ?? 'Servidor',
                                            'data'   => now(),
                                            'sistema'=> 'SGE-EPIs',
                                        ],
                                    ],
                                ];

                                $outR = ComprovanteService::gerar('RECUSA', $payloadRecusa);
                                $pdfRecusaUrl = url($outR['path']);

                                foreach ($recusados as $r) {
                                    EntregaRecusa::create([
                                        'entrega_id'       => $record->id,
                                        'entrega_item_id'  => $r['item']->id,
                                        'motivo'           => $r['motivo'],
                                        'assinado'         => true,
                                        'assinante_user_id'=> $usr->id,
                                        'assinada_em'      => now(),
                                        'hash_token'       => $outR['hash'],
                                        'pdf_path'         => $outR['path'],
                                    ]);
                                }
                            }
                        });

                        // 6) feedback visual no Filament (link(s) para PDFs)
                        $links = [];
                        if ($pdfEntregaUrl) $links[] = "<a href=\"{$pdfEntregaUrl}\" target=\"_blank\">PDF de Entrega</a>";
                        if ($pdfRecusaUrl)  $links[] = "<a href=\"{$pdfRecusaUrl}\" target=\"_blank\">PDF de Recusa</a>";

                        \Filament\Notifications\Notification::make()
                            ->title('Processo concluído')
                            ->body($links ? 'Documentos gerados: ' . implode(' | ', $links) : 'Não havia itens aceitos ou recusados.')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }
    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();
        $user  = auth()->user();
        if ($user->isAdmin() || $user->isCentral()) {
            return $query;
        }
        $ids = $user->allowedUnidadeIds();
        return $query->whereIn('unidade_id', $ids);
    }
    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListEntregas::route('/'),
            'create' => Pages\CreateEntrega::route('/create'),
            'edit'   => Pages\EditEntrega::route('/{record}/edit'),
            'view'   => Pages\ViewEntrega::route('/{record}'),
        ];
    }
}
