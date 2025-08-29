<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name','email','matricula','password','role'];

    protected $hidden = ['password','remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed', // Laravel já aplica hash ao salvar
        ];
    }

    /** Quem pode logar no CMS */
    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, ['ADMIN','CENTRAL','RESPONSAVEL']);
    }

    public function servidor() { return $this->hasOne(Servidor::class); }

    public function responsavelUnidades()
    {
        return $this->belongsToMany(\App\Models\Unidade::class, 'responsavel_unidade')->withTimestamps();
    }

    public function isAdmin(): bool { return $this->role === 'ADMIN'; }

    /** Considera CENTRAL se role='CENTRAL' ou se for responsável da unidade ALMOX */
    public function isCentral(): bool
    {
        if ($this->role === 'CENTRAL') return true;
        return $this->responsavelUnidades()->where('tipo', 'ALMOX')->exists();
    }

    /** IDs de unidades que o usuário pode ver/operar */
    public function allowedUnidadeIds(): array
    {
        if ($this->isAdmin() || $this->isCentral()) {
            return \App\Models\Unidade::pluck('id')->all();
        }
        return $this->responsavelUnidades()->pluck('unidades.id')->all();
    }

    /** Uma unidade “padrão” para selects (primeira permitida) */
    public function defaultUnidadeId(): ?int
    {
        $ids = $this->allowedUnidadeIds();
        return $ids[0] ?? null;
    }
}
