<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Estoque;


class LoteEntrada extends Model
{
    protected $table = 'lotes_entrada';

    protected $fillable = [
        'epi_id','unidade_id','data_entrada','nf_numero','valor_unit','quantidade'
    ];

    public function epi(){ return $this->belongsTo(Epi::class); }
    public function unidade(){ return $this->belongsTo(Unidade::class); }



    protected static function booted()
    {
        static::created(function (LoteEntrada $lote) {
            $estoque = Estoque::firstOrCreate(
                ['unidade_id'=>$lote->unidade_id,'epi_id'=>$lote->epi_id],
                ['qtd_atual'=>0,'qtd_minima'=>0]
            );
            $estoque->increment('qtd_atual', $lote->quantidade);
        });
    }

}

