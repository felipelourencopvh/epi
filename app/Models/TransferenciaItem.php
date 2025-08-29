<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferenciaItem extends Model
{
    protected $table = 'transferencia_itens';
    protected $fillable = ['transferencia_id','epi_id','quantidade','quantidade_liberada'];

    public function transferencia(){ return $this->belongsTo(Transferencia::class); }
    public function epi(){ return $this->belongsTo(Epi::class); }


}
