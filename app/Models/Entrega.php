<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Entrega extends Model
{
   protected $table = 'entregas';

    protected $fillable = [
        'servidor_id','unidade_id','responsavel_id','data_entrega','termo_assinado',
        'solicitacao_id','hash_token','pdf_path','assinante_user_id','assinada_em'
    ];

    protected $casts = ['data_entrega' => 'datetime', 'termo_assinado' => 'boolean'];

    public function solicitacao(){ return $this->belongsTo(Solicitacao::class); }

    public function itens(){ return $this->hasMany(EntregaItem::class); }
    public function servidor(){ return $this->belongsTo(Servidor::class); }
    public function unidade(){ return $this->belongsTo(Unidade::class); }
    public function responsavel(){ return $this->belongsTo(User::class, 'responsavel_id'); }

    // app/Models/Entrega.php
    public function recusas()
    {
        return $this->hasMany(EntregaRecusa::class, 'entrega_id');
    }



}
