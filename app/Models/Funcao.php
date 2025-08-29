<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Funcao extends Model
{

    protected $table = 'funcoes';   // <- importante
    protected $fillable = ['nome','ativo'];

    public function epis()
    {
        return $this->belongsToMany(Epi::class, 'epi_funcao')
            ->withPivot(['obrigatorio','periodicidade_dias'])
            ->withTimestamps();
    }
}

