<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LoteEntradaResource\Pages;
use App\Models\LoteEntrada;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;

class LoteEntradaResource extends Resource
{
    protected static ?string $model = LoteEntrada::class;

    protected static ?string $navigationGroup = 'Logística entre Unidades';

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';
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
            Forms\Components\Select::make('epi_id')
                ->relationship('epi', 'nome')
                ->searchable()
                ->required(),

            Forms\Components\Select::make('unidade_id')
                ->relationship(
                    'unidade',
                    'nome',
                    modifyQueryUsing: function (Builder $query) use ($ids) {
                        $query->whereIn('id', $ids);
                    },
                )
                ->default($defaultUnidade)
                ->searchable()
                ->required(),

            Forms\Components\DatePicker::make('data_entrada')->required(),
            Forms\Components\TextInput::make('nf_numero')->label('NF')->maxLength(50),
            Forms\Components\TextInput::make('valor_unit')->numeric()->minValue(0)->prefix('R$'),
            Forms\Components\TextInput::make('quantidade')->numeric()->minValue(1)->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('epi.nome')->label('EPI')->searchable(),
                Tables\Columns\TextColumn::make('unidade.nome')->label('Unidade'),
                Tables\Columns\TextColumn::make('data_entrada')->date(),
                Tables\Columns\TextColumn::make('nf_numero')->label('NF'),
                Tables\Columns\TextColumn::make('valor_unit')->money('BRL', true),
                Tables\Columns\TextColumn::make('quantidade'),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function canViewAny(): bool
    {
        $u = auth()->user();
        return $u?->isAdmin() || $u?->isCentral();
    }
    public static function canCreate(): bool
    {
        return self::canViewAny();
    }
    public static function canEdit($record): bool
    {
        return self::canViewAny();
    }
    public static function canDelete($record): bool
    {
        return self::canViewAny();
    }
    public static function canDeleteAny(): bool
    {
        return self::canViewAny();
    }
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLoteEntradas::route('/'),
            'create' => Pages\CreateLoteEntrada::route('/create'),
            'edit' => Pages\EditLoteEntrada::route('/{record}/edit'),
        ];
    }
}
