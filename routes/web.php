<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicEntregaController;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/aceite-entregas', [PublicEntregaController::class, 'index'])->name('aceite.index');
Route::post('/aceite-entregas/{entrega}/confirmar', [PublicEntregaController::class, 'confirmar'])
    ->name('aceite.confirmar');
