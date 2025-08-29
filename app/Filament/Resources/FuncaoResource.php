<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FuncaoResource\Pages;
use App\Models\Funcao;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;

class FuncaoResource extends Resource
{
    protected static ?string $model = Funcao::class;

    protected static ?string $navigationGroup = 'Catálogo & Regras';

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';
    protected static ?string $navigationLabel = 'Funções';


    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('nome')->required()->unique(ignoreRecord: true),
            Forms\Components\Toggle::make('ativo')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')->searchable()->sortable(),
                Tables\Columns\IconColumn::make('ativo')->boolean(),
                Tables\Columns\TextColumn::make('created_at')->date(),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }
    public static function shouldRegisterNavigation(): bool
    {
        $u = auth()->user();
        return $u?->isAdmin() || $u?->isCentral();
    }

// Bloqueia acesso às páginas / ações (rota direta, botões, etc.)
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
            'index' => Pages\ListFuncaos::route('/'),
            'create' => Pages\CreateFuncao::route('/create'),
            'edit' => Pages\EditFuncao::route('/{record}/edit'),
        ];
    }
}
