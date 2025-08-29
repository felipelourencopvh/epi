<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Servidor extends Model
{

    protected $table = 'servidores';
    protected $fillable = [
        'nome','matricula','funcao_id','unidade_id','admissao','demissao','status','user_id'
    ];

    public function funcao(){ return $this->belongsTo(Funcao::class); }
    public function unidade(){ return $this->belongsTo(Unidade::class); }

    public function solicitacoes(){ return $this->hasMany(Solicitacao::class); }
    public function entregas(){ return $this->hasMany(Entrega::class); }

    public function user(){ return $this->belongsTo(User::class); }

    protected static function booted()
    {
        static::updating(function (Servidor $srv) {
            if ($srv->user_id) {
                $dirty = [];
                if ($srv->isDirty('nome'))      $dirty['name'] = $srv->nome;
                if ($srv->isDirty('matricula')) $dirty['matricula'] = $srv->matricula;
                if ($dirty) User::whereKey($srv->user_id)->update($dirty);
            }
        });
    }
}
