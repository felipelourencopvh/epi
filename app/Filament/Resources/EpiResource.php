<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EpiResource\Pages;
use App\Models\Epi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;

class EpiResource extends Resource
{
    protected static ?string $model = Epi::class;

    protected static ?string $navigationGroup = 'Catálogo & Regras';

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('nome')->required(),
            Forms\Components\TextInput::make('ca')->label('CA')->maxLength(50),
            Forms\Components\DatePicker::make('validade_ca')->label('Validade do CA'),
            Forms\Components\Select::make('unidade_medida')->options([
                'UN' => 'UN',
                'PAR' => 'PAR',
                'CX' => 'CX',
            ])->default('UN')->required(),
            Forms\Components\Toggle::make('reutilizavel')->default(false),
            Forms\Components\Toggle::make('ativo')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('ca')->label('CA')->searchable(),
                Tables\Columns\TextColumn::make('validade_ca')->date(),
                Tables\Columns\TextColumn::make('unidade_medida'),
                Tables\Columns\IconColumn::make('reutilizavel')->boolean(),
                Tables\Columns\IconColumn::make('ativo')->boolean(),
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
            'index' => Pages\ListEpis::route('/'),
            'create' => Pages\CreateEpi::route('/create'),
            'edit' => Pages\EditEpi::route('/{record}/edit'),
        ];
    }
}
