<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Epi extends Model
{
    protected $fillable = ['nome','ca','validade_ca','unidade_medida','reutilizavel','ativo'];

    public function funcoes()
    {
        return $this->belongsToMany(Funcao::class, 'epi_funcao')
            ->withPivot(['obrigatorio','periodicidade_dias'])
            ->withTimestamps();
    }
    public function unidadesPermitidas(){
        return $this->belongsToMany(Unidade::class,'epi_unidade')->withTimestamps();
    }
}

