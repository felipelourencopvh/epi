<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transferencia extends Model
{
    protected $fillable = ['origem_unidade_id','destino_unidade_id','status','hash_token','pdf_path'];
    public function origem(){ return $this->belongsTo(Unidade::class,'origem_unidade_id'); }
    public function destino(){ return $this->belongsTo(Unidade::class,'destino_unidade_id'); }
    public function itens(){ return $this->hasMany(TransferenciaItem::class); }
}
