<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServidorResource\Pages;
use App\Models\Servidor;
use App\Models\Unidade;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;

class ServidorResource extends Resource
{
    protected static ?string $model = Servidor::class;

    protected static ?string $navigationGroup = 'Atendimento ao Servidor';
    protected static ?string $navigationIcon  = 'heroicon-o-user';
    protected static ?string $navigationLabel = 'Servidores';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user  = auth()->user();

        if ($user->isAdmin() || $user->isCentral()) {
            return $query;
        }

        return $query->whereIn('unidade_id', $user->allowedUnidadeIds());
    }

    public static function form(Form $form): Form
    {
        $user           = auth()->user();
        $ids            = $user->allowedUnidadeIds();
        $defaultUnidade = $user->defaultUnidadeId();

        return $form->schema([
            Forms\Components\TextInput::make('nome')->required(),

            Forms\Components\TextInput::make('matricula')
                ->required()
                ->unique(ignoreRecord: true),

            Forms\Components\Select::make('funcao_id')
                ->relationship('funcao', 'nome')
                ->searchable()
                ->preload(),

            Forms\Components\Select::make('unidade_id')
                ->relationship(
                    'unidade',
                    'nome',
                    modifyQueryUsing: fn (Builder $query) => $query->whereIn('id', $ids)
                )
                ->default($defaultUnidade)
                ->searchable()
                ->preload(),

            Forms\Components\DatePicker::make('admissao'),
            Forms\Components\DatePicker::make('demissao'),

            Forms\Components\Select::make('status')
                ->options(['ATIVO' => 'ATIVO', 'INATIVO' => 'INATIVO'])
                ->default('ATIVO')
                ->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('matricula')->searchable(),
                Tables\Columns\TextColumn::make('funcao.nome')->label('Função')->toggleable(),
                Tables\Columns\TextColumn::make('unidade.nome')->label('Unidade')->toggleable(),

                // (opcional) mostrar o e-mail do usuário
                Tables\Columns\TextColumn::make('user.email')
                    ->label('E-mail')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors(['success' => 'ATIVO', 'danger' => 'INATIVO']),

                Tables\Columns\IconColumn::make('user_id')
                    ->label('Acesso')
                    ->boolean()
                    ->trueIcon('heroicon-o-check')
                    ->falseIcon('heroicon-o-x-mark'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                // Tornar RESPONSÁVEL
                Tables\Actions\Action::make('tornarResponsavel')
                    ->label('Tornar responsável')
                    ->icon('heroicon-o-user-plus')
                    ->color('primary')
                    ->form(function () {
                        $ids = auth()->user()->allowedUnidadeIds();

                        return [
                            Forms\Components\TextInput::make('email')
                                ->label('E-mail (login do CMS)')
                                ->email()
                                ->required(),

                            Forms\Components\TextInput::make('password')
                                ->label('Senha')
                                ->password()
                                ->required()
                                ->confirmed(),

                            Forms\Components\TextInput::make('password_confirmation')
                                ->label('Confirmar senha')
                                ->password()
                                ->required(),

                            Forms\Components\Select::make('unidades')
                                ->label('Unidades onde será responsável')
                                ->multiple()
                                ->options(Unidade::whereIn('id', $ids)->orderBy('nome')->pluck('nome', 'id'))
                                ->required(),
                        ];
                    })
                    ->action(function (Servidor $record, array $data) {
                        // reaproveita user existente ou cria novo
                        $user = $record->user_id ? User::find($record->user_id) : new User();

                        $user->fill([
                            'name'      => $record->nome,
                            'email'     => $data['email'],
                            'matricula' => $record->matricula,
                            'password'  => $data['password'], // cast 'hashed' do Model User cuida
                            'role'      => 'RESPONSAVEL',
                        ])->save();

                        // vincula e sincroniza responsabilidades
                        $record->update(['user_id' => $user->id]);
                        $user->responsavelUnidades()->sync($data['unidades']);

                        unset($data['password_confirmation']);
                    }),

                // Criar CONTA (servidor comum)
                Tables\Actions\Action::make('criarConta')
                    ->label('Criar conta')
                    ->icon('heroicon-o-user-plus')
                    ->visible(fn (Servidor $record) => !$record->user_id)
                    ->form([
                        Forms\Components\TextInput::make('email')
                            ->label('E-mail (opcional)')
                            ->email(),

                        Forms\Components\TextInput::make('password')
                            ->password()
                            ->required()
                            ->confirmed()
                            ->label('Senha inicial'),

                        Forms\Components\TextInput::make('password_confirmation')
                            ->password()
                            ->required()
                            ->label('Confirme a senha'),
                    ])
                    ->action(function (Servidor $record, array $data) {
                        $user = User::create([
                            'name'      => $record->nome,
                            'email'     => $data['email'] ?? null,
                            'matricula' => $record->matricula,
                            'password'  => $data['password'], // cast 'hashed' do Model User cuida
                            'role'      => 'SERVIDOR',
                        ]);

                        $record->update(['user_id' => $user->id]);
                    }),

                // Resetar SENHA
                Tables\Actions\Action::make('resetSenha')
                    ->label('Resetar senha')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->visible(fn (Servidor $record) => (bool) $record->user_id)
                    ->form([
                        Forms\Components\TextInput::make('password')
                            ->password()
                            ->required()
                            ->confirmed()
                            ->label('Nova senha'),

                        Forms\Components\TextInput::make('password_confirmation')
                            ->password()
                            ->required()
                            ->label('Confirme a nova senha'),
                    ])
                    ->action(function (Servidor $record, array $data) {
                        $user = User::findOrFail($record->user_id);
                        $user->password = Hash::make($data['password']); // 🔒 Aplica hash manualmente
                        $user->save();
                    }),

                // ✅ Atualizar E-MAIL (novo botão)
                Tables\Actions\Action::make('editarEmail')
                    ->label('Atualizar e-mail')
                    ->icon('heroicon-o-at-symbol')
                    ->visible(fn (Servidor $r) => (bool) $r->user_id)
                    ->form(fn (Servidor $r) => [
                        Forms\Components\TextInput::make('email')
                            ->label('E-mail de acesso')
                            ->email()
                            ->required()
                            ->default($r->user?->email),
                    ])
                    ->action(function (Servidor $record, array $data) {
                        // valida unicidade ignorando o próprio usuário vinculado
                        Validator::make($data, [
                            'email' => [
                                'required',
                                'email',
                                Rule::unique('users', 'email')->ignore($record->user_id),
                            ],
                        ])->validate();

                        $record->user?->update(['email' => $data['email']]);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListServidors::route('/'),
            'create' => Pages\CreateServidor::route('/create'),
            'edit'   => Pages\EditServidor::route('/{record}/edit'),
        ];
    }
}
