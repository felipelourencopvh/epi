<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SolicitacaoResource\Pages;
use App\Models\Solicitacao;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use App\Services\ComprovanteService;
use App\Services\EpiPolicyService;
use App\Models\{Entrega,EntregaItem,Transferencia,TransferenciaItem,Estoque,Epi,Servidor,Unidade};
use Illuminate\Database\Eloquent\Builder;



class SolicitacaoResource extends Resource
{
    protected static ?string $model = Solicitacao::class;

    protected static ?string $navigationGroup = 'Atendimento ao Servidor';
    protected static ?string $navigationIcon = 'heroicon-o-inbox';

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();
        $user  = auth()->user();
        if ($user->isAdmin() || $user->isCentral()) return $query;
        return $query->whereIn('unidade_id', $user->allowedUnidadeIds());
    }


    public static function form(Form $form): Form
    {
        $user = auth()->user();
        $ids  = $user->allowedUnidadeIds();
        $defaultUnidade = $user->defaultUnidadeId();
        $isSede = $user->isAdmin() || $user->isCentral();

        return $form->schema([
            Forms\Components\Select::make('tipo')
                ->label('Tipo da solicitação')
                ->options([
                    'SERVIDOR'          => 'SERVIDOR',
                    'REPOSICAO_UNIDADE' => 'Reposição p/ Unidade',
                ])
                ->default('SERVIDOR')
                ->required()
                ->reactive(),

            // Servidor (visível só quando tipo = SERVIDOR)
            Forms\Components\Select::make('servidor_id')
                ->label('Servidor')
                ->relationship(
                    'servidor',
                    'nome',
                    modifyQueryUsing: fn (Builder $query) =>
                    $isSede ? $query : $query->whereIn('unidade_id', $ids)
                )
                ->searchable()
                ->visible(fn (callable $get) => $get('tipo') === 'SERVIDOR')
                ->required(fn (callable $get) => $get('tipo') === 'SERVIDOR'),

            // Unidade de atendimento (onde será atendida a solicitação)
            Forms\Components\Select::make('unidade_id')
                ->label('Unidade de atendimento')
                ->relationship(
                    'unidade',
                    'nome',
                    modifyQueryUsing: fn (Builder $query) => $query->whereIn('id', $ids)
                )
                ->default($defaultUnidade)
                ->searchable()
                ->required(),

            Forms\Components\Select::make('status')
                ->options([
                    'ABERTA'       => 'ABERTA',
                    'ATENDIDA'     => 'ATENDIDA',
                    'PARCIAL'      => 'PARCIAL',
                    'CANCELADA'    => 'CANCELADA',
                ])
                ->default('ABERTA'),

            Forms\Components\Textarea::make('observacao')->columnSpanFull(),

            Forms\Components\Repeater::make('itens')
                ->relationship()
                ->schema([
                    Forms\Components\Select::make('epi_id')
                        ->relationship('epi','nome')
                        ->searchable()
                        ->required(),
                    Forms\Components\TextInput::make('quantidade')
                        ->numeric()->minValue(1)->required(),
                    Forms\Components\TextInput::make('motivo')
                        ->maxLength(255),
                ])
                ->minItems(1)
                ->grid(3)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tipo')->badge(),
                Tables\Columns\TextColumn::make('servidor.nome')->label('Servidor')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('unidade.nome')->label('Unidade Atendimento'),
                Tables\Columns\BadgeColumn::make('status')->colors([
                    'warning'=>'ABERTA','info'=>'EM_SEPARACAO','success'=>'ATENDIDA','danger'=>'CANCELADA'
                ]),
            ])
            ->actions([
                Tables\Actions\Action::make('pdf')
                    ->label('Gerar Comprovante (PDF)')
                    ->icon('heroicon-o-document-text')
                    ->visible(fn($record) => empty($record->pdf_path))
                    ->action(function(Solicitacao $record){
                        $itens = $record->itens()->with('epi')->get()->map(fn($it) => [
                            'ca'=>$it->epi->ca,'nome'=>$it->epi->nome,'qtd'=>$it->quantidade,'tipo'=>$it->epi->unidade_medida
                        ])->toArray();

                        if ($record->tipo === 'SERVIDOR') {
                            $payload = [
                                'servidor_nome'=>$record->servidor?->nome,
                                'servidor_matricula'=>$record->servidor?->matricula,
                                'itens'=>$itens,
                            ];
                            $out = ComprovanteService::gerar('SOLICITACAO', $payload);
                        } else {
                            $payload = [
                                'unidade_nome'=>$record->solicitanteUnidade?->nome ?? $record->unidade?->nome,
                                'responsavel_nome'=>auth()->user()?->name,
                                'itens'=>$itens,
                            ];
                            $out = ComprovanteService::gerar('SOLICITACAO', $payload);
                        }

                        $record->update(['hash_token'=>$out['hash'],'pdf_path'=>$out['path'],'status'=>'EM_SEPARACAO']);
                    }),

                Tables\Actions\Action::make('atender')
                    ->label('Atender')
                    ->color('success')->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->action(function(Solicitacao $record){
                        \DB::transaction(function() use ($record){
                            // Validação de EPI por função/unidade
                            foreach ($record->itens()->with('epi')->get() as $it) {
                                $epi = $it->epi;
                                $okFunc = EpiPolicyService::allowedForFuncionario($epi, $record->servidor);
                                $okUnd  = EpiPolicyService::allowedForUnidade($epi, $record->unidade);
                                if (!($okFunc || $okUnd)) {
                                    abort(422, "EPI {$epi->nome} não permitido para a função/unidade.");
                                }
                            }

                            if ($record->tipo === 'SERVIDOR') {
                                // Cria Entrega vinculada (SEM baixar estoque ainda)
                                $entrega = Entrega::create([
                                    'servidor_id'=>$record->servidor_id,
                                    'unidade_id'=>$record->unidade_id,
                                    'responsavel_id'=>auth()->id(),
                                    'solicitacao_id'=>$record->id,
                                    'data_entrega'=>now(),
                                    'termo_assinado'=>false,
                                ]);
                                foreach ($record->itens as $it) {
                                    EntregaItem::create([
                                        'entrega_id'=>$entrega->id,
                                        'epi_id'=>$it->epi_id,
                                        'quantidade'=>$it->quantidade,
                                        'mer'=>'PRIMEIRA_ENTREGA',
                                    ]);
                                }
                            } else {
                                // Reposição de unidade => Transferência ALMOX -> unidade solicitante
                                $origem = Unidade::where('tipo','ALMOX')->firstOrFail();
                                $destino = $record->solicitante_unidade_id ?? $record->unidade_id;
                                $transf = \App\Models\Transferencia::create([
                                    'origem_unidade_id'=>$origem->id,
                                    'destino_unidade_id'=>$destino,
                                    'status'=>'ENVIADA',
                                ]);
                                foreach ($record->itens as $it) {
                                    TransferenciaItem::create([
                                        'transferencia_id'=>$transf->id,
                                        'epi_id'=>$it->epi_id,
                                        'quantidade'=>$it->quantidade,
                                    ]);
                                }

                                // Gera comprovante de solicitação/envio
                                $itens = $record->itens()->with('epi')->get()->map(fn($it)=>[
                                    'ca'=>$it->epi->ca,'nome'=>$it->epi->nome,'qtd'=>$it->quantidade,'tipo'=>$it->epi->unidade_medida
                                ])->toArray();
                                $out = \App\Services\ComprovanteService::gerar('SOLICITACAO', [
                                    'unidade_nome'=>$record->solicitanteUnidade?->nome ?? 'UNIDADE',
                                    'responsavel_nome'=>auth()->user()?->name,
                                    'itens'=>$itens,
                                ]);
                                $transf->update(['hash_token'=>$out['hash'],'pdf_path'=>$out['path']]);
                            }

                            $record->update(['status'=>'ATENDIDA']);
                        });
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSolicitacaos::route('/'),
            'create' => Pages\CreateSolicitacao::route('/create'),
            'edit' => Pages\EditSolicitacao::route('/{record}/edit'),
            'view' => Pages\ViewSolicitacao::route('/{record}'),
        ];
    }
}
