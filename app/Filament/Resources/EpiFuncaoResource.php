<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EpiFuncaoResource\Pages;
use App\Models\EpiFuncao;
use App\Models\Funcao;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Models\EpiFuncao as EpiFuncaoModel;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class EpiFuncaoResource extends Resource
{
    protected static ?string $model = EpiFuncao::class;

    protected static ?string $navigationGroup = 'Catálogo & Regras';
    protected static ?string $navigationIcon  = 'heroicon-o-link';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('epi_id')
                ->relationship('epi','nome')
                ->searchable()
                ->preload()
                ->required()
                // na edição não deixa trocar o EPI base
                ->disabled(fn (? \App\Models\EpiFuncao $record) => (bool) $record?->exists),

            Forms\Components\MultiSelect::make('funcao_ids')
                ->label('Funções')
                ->options(fn () => Funcao::orderBy('nome')->pluck('nome','id'))
                ->searchable()
                ->placeholder('Selecione uma ou mais funções…')
                ->required()
                ->dehydrated(true)   ,        // entra no $data para validação
//                ->saveRelationships(false),  // não tenta salvar direto

            Forms\Components\Toggle::make('obrigatorio')->default(true),

            Forms\Components\TextInput::make('periodicidade_dias')
                ->numeric()
                ->minValue(1)
                ->label('Periodicidade (dias)')
                ->nullable(),
        ])->columns(2);
    }


    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('epi.nome')->label('EPI')->searchable(),
                Tables\Columns\TextColumn::make('funcao.nome')->label('Função')->searchable(),
                Tables\Columns\IconColumn::make('obrigatorio')->boolean(),
                Tables\Columns\TextColumn::make('periodicidade_dias')->label('Período (dias)'),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function shouldRegisterNavigation(): bool
    {
        $u = auth()->user();
        return $u?->isAdmin() || $u?->isCentral();
    }

    public static function canViewAny(): bool
    {
        $u = auth()->user();
        return $u?->isAdmin() || $u?->isCentral();
    }
    public static function canCreate(): bool { return self::canViewAny(); }
    public static function canEdit($record): bool { return self::canViewAny(); }
    public static function canDelete($record): bool { return self::canViewAny(); }
    public static function canDeleteAny(): bool { return self::canViewAny(); }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListEpiFuncaos::route('/'),
            'create' => Pages\CreateEpiFuncao::route('/create'),
            'edit'   => Pages\EditEpiFuncao::route('/{record}/edit'),
        ];
    }
}
