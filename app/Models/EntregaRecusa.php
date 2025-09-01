<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EntregaRecusa extends Model
{
    protected $fillable = [
        'entrega_id','entrega_item_id','motivo',
        'assinado','pdf_path','hash_token','assinada_em','assinante_user_id'
    ];

    public function entrega()      { return $this->belongsTo(Entrega::class); }
    public function entregaItem()  { return $this->belongsTo(\App\Models\EntregaItem::class); }
    public function assinante()    { return $this->belongsTo(\App\Models\User::class, 'assinante_user_id'); }

    public function item()        { return $this->entregaItem(); }

}
