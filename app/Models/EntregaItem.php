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


    // App\Models\EntregaItem.php
    public function getMerTextoAttribute(): string
    {
        $byKey = [
            'PRIMEIRA_ENTREGA' => '4 - Primeira entrega / Admissão',
            'DANO_JUSTIFICADO' => '1 - Substituição por dano justificado',
            'DANO_PROPRIO'     => '2 - Substituição por dano próprio ou perda',
            'DEVOLUCAO'        => '3 - Devolução / Demissão / Mudança de função',
        ];
        $byNum = [
            1 => '1 - Substituição por dano justificado',
            2 => '2 - Substituição por dano próprio ou perda',
            3 => '3 - Devolução / Demissão / Mudança de função',
            4 => '4 - Primeira entrega / Admissão',
        ];

        $v = $this->mer;
        if (is_string($v)) {
            $k = strtoupper(trim($v));
            return $byKey[$k] ?? $v;
        }
        if (is_numeric($v)) {
            return $byNum[(int)$v] ?? (string)$v;
        }
        return '-';
    }

}
