<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EpiFuncao extends Model
{
    protected $table = 'epi_funcao';
    protected $fillable = ['epi_id','funcao_id','obrigatorio','periodicidade_dias'];


    public function epi(){ return $this->belongsTo(Epi::class); }
    public function funcao(){ return $this->belongsTo(Funcao::class); }
}
