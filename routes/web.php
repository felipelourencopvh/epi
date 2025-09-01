<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicEntregaController;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/aceite-entregas', [PublicEntregaController::class, 'index'])->name('aceite.index');
Route::post('/aceite-entregas/{entrega}/confirmar', [PublicEntregaController::class, 'confirmar'])
    ->name('aceite.confirmar');

Route::get('/documento/{tipo}/{hash}', [PublicEntregaController::class, 'validarDocumento'])
    ->name('doc.validar');

// Terminal público (lista + seleção + aceite)
Route::get('/aceite/{entrega}', [\App\Http\Controllers\PublicEntregaController::class, 'selecionar'])
    ->name('aceite.selecionar');
Route::post('/aceite/{entrega}/autenticar', [\App\Http\Controllers\PublicEntregaController::class, 'autenticar'])
    ->name('aceite.autenticar');
Route::post('/aceite/{entrega}/processar', [\App\Http\Controllers\PublicEntregaController::class, 'processar'])
    ->name('aceite.processar');
