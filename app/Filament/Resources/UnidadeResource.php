<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UnidadeResource\Pages;
use App\Models\Unidade;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;
use App\Models\User;
use Filament\Forms\Components\Actions\Action;


class UnidadeResource extends Resource
{
    protected static ?string $model = Unidade::class;
    protected static ?string $navigationGroup = 'Logística entre Unidades';

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('nome')
                ->required()
                ->maxLength(255),
            Forms\Components\Toggle::make('is_centro_distribuicao')
                ->label('É Centro de Distribuição?')
                ->helperText('Marque para permitir que outras unidades solicitem EPIs desta unidade.')
                ->default(false),

            Forms\Components\Select::make('tipo')
                ->options([
                    'ALMOX'   => 'ALMOX',
                    'UNIDADE' => 'UNIDADE',
                    'USINA'   => 'USINA',
                ])
                ->default('UNIDADE')
                ->required(),

            Forms\Components\Toggle::make('ativo')->default(true),
        ]);
    }


    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('tipo')->badge()->sortable(),
                Tables\Columns\IconColumn::make('ativo')->boolean(),

                Tables\Columns\IconColumn::make('is_centro_distribuicao')
                    ->label('CD?')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([])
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
            'index' => Pages\ListUnidades::route('/'),
            'create' => Pages\CreateUnidade::route('/create'),
            'edit' => Pages\EditUnidade::route('/{record}/edit'),
        ];
    }
}
