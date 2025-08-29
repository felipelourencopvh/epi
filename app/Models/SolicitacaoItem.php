<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolicitacaoItem extends Model
{
    protected $table = 'solicitacao_itens';// <- adicione isto

    protected $fillable = ['solicitacao_id','epi_id','quantidade','motivo'];

    public function solicitacao(){ return $this->belongsTo(Solicitacao::class); }
    public function epi(){ return $this->belongsTo(Epi::class); }
}
