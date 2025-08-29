<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recusa extends Model
{
    protected $fillable = ['entrega_item_id','justificativa','assinado'];

    protected $casts = ['assinado' => 'boolean'];

    public function entregaItem(){ return $this->belongsTo(EntregaItem::class); }
}
