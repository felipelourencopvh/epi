<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EstoqueResource\Pages;
use App\Models\Estoque;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;

class EstoqueResource extends Resource
{
    protected static ?string $model = Estoque::class;
    protected static ?string $navigationGroup = 'Logística entre Unidades';

    protected static ?string $navigationIcon = 'heroicon-o-cube';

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

        return $form->schema([
            Forms\Components\Select::make('unidade_id')
                ->relationship(
                    'unidade',
                    'nome',
                    modifyQueryUsing: fn (Builder $query) =>  // <— TYPE-HINT & use $query
                    $query->whereIn('id', $ids)
                )
                ->default($defaultUnidade)
                ->searchable()
                ->required(),

            Forms\Components\Select::make('epi_id')
                ->relationship('epi','nome')
                ->searchable()
                ->required(),

            Forms\Components\TextInput::make('qtd_atual')->numeric()->minValue(0)->required(),
            Forms\Components\TextInput::make('qtd_minima')->numeric()->minValue(0)->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('unidade.nome')->label('Unidade')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('epi.nome')->label('EPI')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('qtd_atual')->label('Atual'),
                Tables\Columns\TextColumn::make('qtd_minima')->label('Mínima')
                    ->color(fn($record) => $record->qtd_atual < $record->qtd_minima ? 'danger' : null),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEstoques::route('/'),
            'create' => Pages\CreateEstoque::route('/create'),
            'edit' => Pages\EditEstoque::route('/{record}/edit'),
        ];
    }
}
