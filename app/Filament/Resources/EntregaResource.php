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
                            // caminho para pegar o servidor selecionado a partir do repeater
                            // em v3 normalmente funciona direto 'servidor_id'; se precisar, use '../../servidor_id'
                            $servidorId = $get('../../servidor_id') ?? $get('servidor_id');
                            if (! $servidorId) {
                                return [];
                            }

                            $servidor = Servidor::with('funcao')->find($servidorId);
                            $funcaoId = $servidor?->funcao?->id;

                            if (! $funcaoId) {
                                return [];
                            }

                            // Se Epi tiver MANY-TO-MANY com Função:
                            return Epi::query()
                                ->whereHas('funcoes', fn($q) => $q->where('funcoes.id', $funcaoId))
                                ->orderBy('nome')
                                ->pluck('nome', 'id');

                            // Se for 1:N (coluna funcao_id), troque por:
                            // return Epi::where('funcao_id', $funcaoId)->orderBy('nome')->pluck('nome', 'id');
                        })
                        ->searchable()
                        ->required()
                        ->reactive()
                        // preencher/atualizar CA ao carregar/alterar
                        ->afterStateHydrated(function ($state, Set $set) {
                            if ($state) $set('ca', Epi::find($state)?->ca);
                        })
                        ->afterStateUpdated(function ($state, Set $set) {
                            $set('ca', Epi::find($state)?->ca);
                        }),

                    Forms\Components\TextInput::make('quantidade')
                        ->numeric()->minValue(1)->required(),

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
                Tables\Columns\TextColumn::make('responsavel.name')->label('Responsável'),
                Tables\Columns\TextColumn::make('data_entrega')->since(),
                Tables\Columns\IconColumn::make('termo_assinado')->label('Termo')->boolean(),
                Tables\Columns\TextColumn::make('pdf_path')
                    ->label('PDF')
                    ->formatStateUsing(fn (?string $state) => $state ? 'Abrir PDF' : '-')
                    ->url(fn (\App\Models\Entrega $record): ?string => $record->pdf_path ? url($record->pdf_path) : null, true)
                    ->openUrlInNewTab()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('confirmar')
                    ->label('Confirmar Recebimento')
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->visible(fn (Entrega $record) => !$record->termo_assinado)
                    ->modalHeading('Assinatura eletrônica')
                    ->form([
                        Forms\Components\TextInput::make('matricula')
                            ->required()
                            ->label('Matrícula do funcionário'),
                        Forms\Components\TextInput::make('senha')
                            ->password()
                            ->required()
                            ->label('Senha'),
                    ])
                    ->action(function (Entrega $record, array $data) {
                        // 1) localizar o usuário pela matrícula informada
                        $usr = User::where('matricula', $data['matricula'])->first();
                        if (!$usr || !$record->servidor || $record->servidor->user_id !== $usr->id) {
                            abort(403, 'Matrícula não corresponde ao servidor desta entrega.');
                        }
                        if (!Hash::check($data['senha'], $usr->password)) {
                            abort(403, 'Senha inválida.');
                        }

                        \DB::transaction(function () use ($record, $usr) {
                            // 2) baixa de estoque (após confirmação)
                            foreach ($record->itens()->with('epi')->get() as $it) {
                                $estoque = \App\Models\Estoque::firstOrCreate(
                                    ['unidade_id' => $record->unidade_id, 'epi_id' => $it->epi_id],
                                    ['qtd_atual' => 0, 'qtd_minima' => 0]
                                );
                                if ($estoque->qtd_atual < $it->quantidade) {
                                    abort(422, "Estoque insuficiente para {$it->epi->nome}.");
                                }
                                $estoque->decrement('qtd_atual', $it->quantidade);
                            }

                            // 3) gerar PDF com cabeçalho + assinaturas + hash
                            $itens = $record->itens()->with('epi')->get()->map(fn ($it) => [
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
                                    'nome'      => $record->servidor?->nome,
                                    'matricula' => $record->servidor?->matricula,
                                    'cargo'     => $record->servidor?->funcao?->nome,
                                ],
                                'unidade' => [
                                    'nome' => $record->unidade?->nome,
                                ],
                                'itens' => $itens,
                                'assinaturas' => [
                                    [
                                        'nome'   => $record->servidor?->nome,
                                        'cargo'  => $record->servidor?->funcao?->nome ?? 'Servidor',
                                        'data'   => now(),
                                        'sistema'=> 'Sistema de Gestão de EPIs (SGE-EPIs)',
                                    ],
                                    [
                                        'nome'   => $record->responsavel?->name ?? 'Responsável pela Entrega',
                                        'cargo'  => 'Responsável pela Entrega',
                                        'data'   => now(),
                                        'sistema'=> 'Sistema de Gestão de EPIs (SGE-EPIs)',
                                    ],
                                ],
                            ];

                            $out = ComprovanteService::gerar('ENTREGA', $payload);

                            // 4) marcar como assinado
                            $record->update([
                                'termo_assinado'    => true,
                                'assinante_user_id' => $usr->id,
                                'assinada_em'       => now(),
                                'hash_token'        => $out['hash'],
                                'pdf_path'          => $out['path'],
                            ]);
                        });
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
