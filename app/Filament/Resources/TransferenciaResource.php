<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransferenciaResource\Pages;
use App\Models\Transferencia;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Filament\Notifications\Notification;
use Illuminate\Validation\Rule;
use App\Models\Unidade;

class TransferenciaResource extends Resource
{
    protected static ?string $model = Transferencia::class;

    protected static ?string $navigationGroup = 'Logística entre Unidades';
    protected static ?string $navigationIcon  = 'heroicon-o-arrow-right-start-on-rectangle';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user  = auth()->user();

        if ($user->isAdmin() || $user->isCentral()) {
            return $query;
        }

        $ids = $user->allowedUnidadeIds();

        // filial vê transferências em que seja origem OU destino
        return $query->where(function ($q) use ($ids) {
            $q->whereIn('origem_unidade_id', $ids)
                ->orWhereIn('destino_unidade_id', $ids);
        });
    }

    public static function form(Form $form): Form
    {
        $user            = auth()->user();
        $ids             = $user->allowedUnidadeIds();
        $defaultUnidade  = $user->defaultUnidadeId();

        // pega um CD padrão (se existir) para preencher para a filial
        $defaultCentroId = Unidade::where('is_centro_distribuicao', true)->value('id');

        $isSede = $user->isAdmin() || $user->isCentral();

        return $form->schema([

            // ORIGEM: para filial, listar apenas Centros de Distribuição; para Sede, livre
            Forms\Components\Select::make('origem_unidade_id')
                ->label('Centro de distribuição (origem)')
                ->relationship(
                    'origem',
                    'nome',
                    modifyQueryUsing: fn (Builder $query) =>
                    $isSede
                        ? $query->orderBy('nome')
                        : $query->where('is_centro_distribuicao', true)->orderBy('nome')
                )
                ->default($isSede ? null : $defaultCentroId)
                ->required()
                ->searchable()
                ->preload()
                ->rules(fn () => $isSede ? [] : [
                    Rule::exists('unidades', 'id')->where('is_centro_distribuicao', 1),
                ])
                ->helperText('Escolha o centro que irá atender a solicitação.'),

            // DESTINO: filial só vê suas próprias unidades
            Forms\Components\Select::make('destino_unidade_id')
                ->relationship(
                    'destino',
                    'nome',
                    modifyQueryUsing: fn (Builder $query) =>
                    $isSede ? $query : $query->whereIn('id', $ids)
                )
                ->default($isSede ? null : $defaultUnidade)
                ->required()
                ->searchable(),

            Forms\Components\Hidden::make('status')->default('SOLICITADA'),

            Forms\Components\Repeater::make('itens')
                ->relationship()
                ->schema([
                    Forms\Components\Select::make('epi_id')
                        ->relationship('epi','nome')->searchable()->required(),
                    Forms\Components\TextInput::make('quantidade')
                        ->numeric()->minValue(1)->required(),
                ])
                ->minItems(1)
                ->columns(2)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSede = $user->isAdmin() || $user->isCentral();
        $destIds = $user->allowedUnidadeIds(); // para validar "receber"

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('origem.nome')->label('Origem')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('destino.nome')->label('Destino')->sortable()->searchable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'SOLICITADA',
                        'info'    => 'SEPARADA',
                        'gray'    => 'ENVIADA',
                        'success' => 'RECEBIDA',
                        'danger'  => 'CANCELADA',
                    ])->sortable(),
                Tables\Columns\TextColumn::make('created_at')->since()->label('Criada'),
            ])
            ->actions([
                // ====== VIEW: mostra solicitada x liberada x a enviar ======
                Tables\Actions\ViewAction::make()
                    ->modalHeading('Detalhes da transferência')
                    ->modalSubmitAction(false)
                    ->form([
                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\TextInput::make('origem_nome')
                                ->label('Centro de distribuição (origem)')
                                ->disabled()
                                ->dehydrated(false)
                                ->formatStateUsing(fn ($record) => $record->origem?->nome),

                            Forms\Components\TextInput::make('destino_nome')
                                ->label('Destino')
                                ->disabled()
                                ->dehydrated(false)
                                ->formatStateUsing(fn ($record) => $record->destino?->nome),
                        ]),

                        Forms\Components\Repeater::make('itens')
                            ->label('Itens')
                            ->schema([
                                Forms\Components\TextInput::make('epi')
                                    ->label('EPI')
                                    ->disabled()
                                    ->dehydrated(false),

                                Forms\Components\TextInput::make('qtd_solicitada')
                                    ->label('Solicitada')
                                    ->numeric()
                                    ->disabled()
                                    ->dehydrated(false),

                                Forms\Components\TextInput::make('qtd_liberada')
                                    ->label('Liberada')
                                    ->numeric()
                                    ->disabled()
                                    ->dehydrated(false),
                            ])
                            ->disableItemCreation()
                            ->disableItemDeletion()
                            ->columns(3)
                            ->formatStateUsing(fn ($record) =>
                            $record->itens()->with('epi')->get()->map(function ($it) {
                                return [
                                    'epi'            => $it->epi?->nome ?? '-',
                                    'qtd_solicitada' => (int) $it->quantidade,
                                    'qtd_liberada'   => (int) ($it->quantidade_liberada ?? 0),
                                ];
                            })->toArray()
                            ),
                    ]),

                // ====== Editar somente enquanto SOLICITADA ======
                Tables\Actions\EditAction::make()
                    ->visible(fn (Transferencia $record) => $record->status === 'SOLICITADA'),

                // ====== SEDE: Separar (define quantidade liberada por item) ======
                Tables\Actions\Action::make('separar')
                    ->label('Separar')
                    ->icon('heroicon-o-archive-box')
                    ->color('info')
                    ->visible(fn (Transferencia $r) => (auth()->user()->isAdmin() || auth()->user()->isCentral()) && $r->status === 'SOLICITADA')
                    ->form(fn (Transferencia $record) => [
                        Forms\Components\Repeater::make('itens')
                            ->label('Itens solicitados')
                            ->default(
                                $record->itens()->with('epi')->get()->map(function ($it) use ($record) {
                                    $disp = \App\Models\Estoque::where('unidade_id', $record->origem_unidade_id)
                                        ->where('epi_id', $it->epi_id)
                                        ->value('qtd_atual') ?? 0;

                                    return [
                                        'id'                 => $it->id,
                                        'epi'                => $it->epi->nome,
                                        'qtd_solicitada'     => (int) $it->quantidade,
                                        'estoque_disponivel' => (int) $disp,
                                        'qtd_liberada'       => $it->quantidade_liberada ?? min((int) $it->quantidade, (int) $disp),
                                    ];
                                })->toArray()
                            )
                            ->schema([
                                Forms\Components\Hidden::make('id'),

                                Forms\Components\TextInput::make('epi')
                                    ->label('EPI')
                                    ->disabled()
                                    ->dehydrated(false),

                                Forms\Components\TextInput::make('qtd_solicitada')
                                    ->label('Solicitada')
                                    ->numeric()
                                    ->disabled()
                                    ->dehydrated(false),

                                Forms\Components\TextInput::make('estoque_disponivel')
                                    ->label('Em estoque (origem)')
                                    ->numeric()
                                    ->disabled()
                                    ->dehydrated(false),

                                Forms\Components\TextInput::make('qtd_liberada')
                                    ->label('Liberar')
                                    ->numeric()
                                    ->minValue(0)
                                    ->rule(fn (Forms\Get $get) =>
                                        'max:' . min(
                                            (int) $get('qtd_solicitada'),
                                            (int) $get('estoque_disponivel')
                                        )
                                    )
                                    ->helperText(fn (Forms\Get $get) => sprintf(
                                        'Solicitado: %d | Disponível: %d | Máx. liberar: %d',
                                        (int) $get('qtd_solicitada'),
                                        (int) $get('estoque_disponivel'),
                                        min((int) $get('qtd_solicitada'), (int) $get('estoque_disponivel'))
                                    ))
                                    ->live(onBlur: true),
                            ])
                            ->columns(4)
                            ->disableItemCreation()
                            ->disableItemDeletion(),
                    ])
                    ->action(function (Transferencia $record, array $data) {
                        if (empty($data['itens']) || !is_array($data['itens'])) {
                            return;
                        }

                        foreach ($data['itens'] as $row) {
                            $item = \App\Models\TransferenciaItem::with('epi')->findOrFail($row['id']);
                            $sol  = (int) $item->quantidade;
                            $lib  = (int) ($row['qtd_liberada'] ?? 0);

                            $disp = (int) (\App\Models\Estoque::where('unidade_id', $record->origem_unidade_id)
                                ->where('epi_id', $item->epi_id)
                                ->value('qtd_atual') ?? 0);

                            $lib = min($lib, $sol, $disp);
                            if ($lib < 0) $lib = 0;

                            $item->update(['quantidade_liberada' => $lib]);
                        }

                        $record->update(['status' => 'SEPARADA']);

                        \Filament\Notifications\Notification::make()
                            ->title('Itens separados')
                            ->body('Quantidades liberadas definidas e status alterado para SEPARADA.')
                            ->success()
                            ->send();
                    }),

                // ====== ENVIAR (baixa estoque origem usando liberada) ======
                Tables\Actions\Action::make('enviar')
                    ->label('Enviar')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->visible(fn (Transferencia $r) =>
                        $isSede && in_array($r->status, ['SOLICITADA','SEPARADA'])
                    )
                    ->requiresConfirmation()
                    ->action(function (Transferencia $record, Tables\Actions\Action $action) {
                        try {
                            \DB::transaction(function () use ($record) {
                                foreach ($record->itens()->with('epi')->get() as $it) {
                                    $qtd = (int) ($it->quantidade_liberada ?? $it->quantidade);

                                    $orig = \App\Models\Estoque::firstOrCreate(
                                        ['unidade_id' => $record->origem_unidade_id, 'epi_id' => $it->epi_id],
                                        ['qtd_atual' => 0, 'qtd_minima' => 0]
                                    );

                                    if ($orig->qtd_atual < $qtd) {
                                        throw new \RuntimeException(
                                            "Estoque insuficiente de {$it->epi->nome} na origem. ".
                                            "Disponível: {$orig->qtd_atual}, Enviar: {$qtd}."
                                        );
                                    }

                                    $orig->decrement('qtd_atual', $qtd);
                                }

                                $record->update(['status' => 'ENVIADA']);
                            });

                            Notification::make()
                                ->title('Transferência enviada')
                                ->body('Baixa realizada no estoque da origem e status alterado para ENVIADA.')
                                ->success()
                                ->send();

                        } catch (\Throwable $e) {
                            if ($record->status === 'SEPARADA') {
                                $record->update(['status' => 'SOLICITADA']);
                            }

                            $action->failure();
                            Notification::make()
                                ->title('Não foi possível enviar')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                // ====== RECEBER (mostra resumo do que vai entrar) ======
                Tables\Actions\Action::make('receber')
                    ->label('Confirmar recebimento')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Transferencia $r) =>
                        $r->status === 'ENVIADA'
                        && (auth()->user()->isAdmin()
                            || auth()->user()->isCentral()
                            || in_array($r->destino_unidade_id, $destIds))
                    )
                    ->form(fn (Transferencia $record) => [
                        Forms\Components\Repeater::make('itens')
                            ->label('Itens a receber')
                            ->default(
                                $record->itens()->with('epi')->get()->map(function ($it) {
                                    $sol = (int) $it->quantidade;
                                    $lib = (int) ($it->quantidade_liberada ?? 0);
                                    $aReceber = (int) ($it->quantidade_liberada ?? $it->quantidade);
                                    return [
                                        'epi'            => $it->epi?->nome ?? '-',
                                        'qtd_solicitada' => $sol,
                                        'qtd_liberada'   => $lib,
                                        'qtd_a_receber'  => $aReceber,
                                    ];
                                })->toArray()
                            )
                            ->schema([
                                Forms\Components\TextInput::make('epi')->label('EPI')->disabled()->dehydrated(false),
                                Forms\Components\TextInput::make('qtd_solicitada')->label('Solicitada')->numeric()->disabled()->dehydrated(false),
                                Forms\Components\TextInput::make('qtd_liberada')->label('Liberada')->numeric()->disabled()->dehydrated(false),
                                Forms\Components\TextInput::make('qtd_a_receber')->label('A receber')->numeric()->disabled()->dehydrated(false),
                            ])
                            ->columns(4)
                            ->disableItemCreation()
                            ->disableItemDeletion(),
                    ])
                    ->requiresConfirmation()
                    ->action(function (Transferencia $record) {
                        \DB::transaction(function () use ($record) {
                            foreach ($record->itens()->with('epi')->get() as $it) {
                                $qtd = (int) ($it->quantidade_liberada ?? $it->quantidade);

                                $dest = \App\Models\Estoque::firstOrCreate(
                                    ['unidade_id' => $record->destino_unidade_id, 'epi_id' => $it->epi_id],
                                    ['qtd_atual' => 0, 'qtd_minima' => 0]
                                );
                                $dest->increment('qtd_atual', $qtd);
                            }
                            $record->update(['status' => 'RECEBIDA']);
                        });
                    }),

                // ====== Desfazer separação ======
                Tables\Actions\Action::make('desfazerSeparacao')
                    ->label('Desfazer separação')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('secondary')
                    ->visible(fn (Transferencia $r) => $isSede && $r->status === 'SEPARADA')
                    ->requiresConfirmation()
                    ->action(fn (Transferencia $r) => $r->update(['status' => 'SOLICITADA'])),

                // ====== Cancelar enquanto não enviado ======
                Tables\Actions\Action::make('cancelar')
                    ->label('Cancelar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Transferencia $r) =>
                        $isSede && in_array($r->status, ['SOLICITADA','SEPARADA'])
                    )
                    ->requiresConfirmation()
                    ->action(fn (Transferencia $r) => $r->update(['status' => 'CANCELADA'])),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListTransferencias::route('/'),
            'create' => Pages\CreateTransferencia::route('/create'),
            'edit'   => Pages\EditTransferencia::route('/{record}/edit'),
        ];
    }
}
