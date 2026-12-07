<?php

use App\Http\Controllers\Admin\AtualizacaoController;
use App\Http\Controllers\Admin\CobrancaController;
use Illuminate\Support\Facades\Route;

// Controle de atualizacoes. Registradas pelo AtualizacoesServiceProvider com o prefixo
// /admin/atualizacoes e os middlewares web, auth e master (so perfil Master).

Route::get('/', [AtualizacaoController::class, 'index'])->name('index');
Route::get('/imprimir', [AtualizacaoController::class, 'imprimir'])->name('imprimir');
Route::get('/nova', [AtualizacaoController::class, 'create'])->name('create');
Route::post('/', [AtualizacaoController::class, 'store'])->name('store');
Route::post('/git', [AtualizacaoController::class, 'buscarGit'])->name('git');
Route::post('/banco/{item}/aplicado', [AtualizacaoController::class, 'marcarAplicado'])
    ->whereNumber('item')
    ->name('banco.aplicado');

// Cobranca: do dia 15 ao dia 15, com os precos de cada coisa e o fechamento do periodo como pago
Route::get('/cobranca', [CobrancaController::class, 'index'])->name('cobranca');
Route::get('/cobranca/imprimir', [CobrancaController::class, 'imprimir'])->name('cobranca.imprimir');
Route::post('/cobranca/precos', [CobrancaController::class, 'precos'])->name('cobranca.precos');
Route::post('/cobranca/negociar', [CobrancaController::class, 'negociar'])->name('cobranca.negociar');
Route::get('/cobranca/descontos', [CobrancaController::class, 'descontos'])->name('cobranca.descontos');
Route::post('/cobranca/fechar', [CobrancaController::class, 'fechar'])->name('cobranca.fechar');
Route::post('/cobranca/{periodo}/reabrir', [CobrancaController::class, 'reabrir'])->whereNumber('periodo')->name('cobranca.reabrir');

Route::get('/{atualizacao}/editar', [AtualizacaoController::class, 'edit'])->whereNumber('atualizacao')->name('edit');
Route::put('/{atualizacao}', [AtualizacaoController::class, 'update'])->whereNumber('atualizacao')->name('update');
Route::delete('/{atualizacao}', [AtualizacaoController::class, 'destroy'])->whereNumber('atualizacao')->name('destroy');
Route::post('/{atualizacao}/juntar', [AtualizacaoController::class, 'juntar'])->whereNumber('atualizacao')->name('juntar');
