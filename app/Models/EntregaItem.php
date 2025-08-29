<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EntregaItem extends Model
{
    protected $table = 'entrega_itens';

    protected $fillable = ['entrega_id','epi_id','quantidade','mer','ca','data_devolucao'];

    protected $casts = ['data_devolucao' => 'date'];

    public function entrega(){ return $this->belongsTo(Entrega::class); }
    public function epi(){ return $this->belongsTo(Epi::class); }
    public function recusa(){ return $this->hasOne(Recusa::class); }
}
