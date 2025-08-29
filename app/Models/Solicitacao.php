<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Solicitacao extends Model
{
    protected $table = 'solicitacoes';
    protected $fillable = [
        'servidor_id','unidade_id','status','observacao',
        'tipo','solicitante_unidade_id','hash_token','pdf_path'
    ];

    public function itens(){ return $this->hasMany(SolicitacaoItem::class); }
    public function servidor(){ return $this->belongsTo(Servidor::class); }
    public function unidade(){ return $this->belongsTo(Unidade::class); }
    public function solicitanteUnidade(){ return $this->belongsTo(Unidade::class,'solicitante_unidade_id'); }
    public function entrega(){ return $this->hasOne(Entrega::class); }

}
