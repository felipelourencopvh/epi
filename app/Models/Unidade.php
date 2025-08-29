<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unidade extends Model
{
    protected $fillable = ['nome','tipo','ativo','is_centro_distribuicao'];

    protected $casts = [
        'is_centro_distribuicao' => 'boolean',
    ];
    public function estoques(){ return $this->hasMany(Estoque::class); }
    public function servidores(){ return $this->hasMany(Servidor::class); }

    public function responsaveis()
    {
        return $this->belongsToMany(\App\Models\User::class, 'responsavel_unidade')->withTimestamps();
    }

}
