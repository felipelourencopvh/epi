<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estoque extends Model
{
    protected $fillable = ['unidade_id','epi_id','qtd_atual','qtd_minima'];

    public function unidade(){ return $this->belongsTo(Unidade::class); }
    public function epi(){ return $this->belongsTo(Epi::class); }
}
