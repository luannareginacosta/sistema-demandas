<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemandaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MunicipioController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\SecretariaController;
use App\Http\Controllers\SetorController;
use App\Http\Controllers\SolicitanteController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;

// Login
Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.store');

// Register
Route::get('register', [AuthController::class, 'showRegisterForm'])->name('register.create');
Route::post('register', [AuthController::class, 'register'])->name('register.store');

Route::get('/search', [HomeController::class, 'search'])->name('search');
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout');

Route::middleware(['auth', 'conexao.municipio'])->group(function () {
    
Route::prefix('municipios')->name('municipios.')->group(function () {
    Route::get('/', [MunicipioController::class, 'index'])->name('index');
    Route::get('/create', [MunicipioController::class, 'create'])->name('create');
    Route::post('/', [MunicipioController::class, 'store'])->name('store');
    Route::get('/{municipio}/edit', [MunicipioController::class, 'edit'])->name('edit');
    Route::put('/{municipio}', [MunicipioController::class, 'update'])->name('update');
    Route::delete('/{municipio}', [MunicipioController::class, 'destroy'])->name('destroy');
});
       Route::get('/notifications/clear', function () {
        $user = Auth::user();
        if ($user) {
$user->unreadNotifications->markAsRead();
        }
        return back()->with('success', 'Notificações limpas com sucesso.');
    })->name('notifications.clear');
// routes/web.php
  Route::get('/notifications', [NotificationsController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/mark-all', [NotificationsController::class, 'markAllRead'])->name('notifications.markAll');
    Route::post('/notifications/{id}/mark', [NotificationsController::class, 'markRead'])->name('notifications.mark');
    Route::delete('/notifications/clear-all', [NotificationsController::class, 'clearAll'])->name('notifications.clearAll');
Route::get('/dashboard', [DashboardController::class,'index'])->name('dashboard.index');
Route::get('/dashboard/data', [DashboardController::class,'data'])->name('dashboard.data');

Route::get('/support', function () {
    return view('pages.support');
})->name('support');
    Route::get('/', [HomeController::class, 'index'])->name('home');

    // Users
    Route::resource('users', UserController::class)->except(['show']);
    Route::get('users/logados', [UserController::class, 'logados'])->name('users.logados');

  Route::resource('setor', SetorController::class);

    // Alternar ativo/inativo
    Route::patch('setor/{setor}/toggle-ativo', [SetorController::class, 'toggleAtivo'])
        ->name('setor.toggleAtivo');

        Route::resource('solicitante', SolicitanteController::class);

Route::resource('demanda', DemandaController::class)->middleware('auth');
 
    // Workflow
Route::post('/demanda/{demanda}/iniciar', [DemandaController::class, 'iniciar'])->name('demanda.iniciar');

Route::post('demanda/{demanda}/encaminhar', [DemandaController::class, 'encaminhar'])->name('demanda.encaminhar');
Route::post('demanda/{demanda}/pausar',      [DemandaController::class, 'pausar'])->name('demanda.pausar');
Route::post('demanda/{demanda}/concluir',    [DemandaController::class, 'concluir'])->name('demanda.concluir');

// AJAX
Route::get('ajax/responsaveis-by-setor', [DemandaController::class, 'responsaveisBySetor'])->name('ajax.responsaveis.bySetor');

Route::get('/demandas/{demanda}/os', [DemandaController::class, 'imprimirOS'])
    ->name('demanda.os');
Route::prefix('categoria')->name('categoria.')->group(function () {
    Route::get('/',             [CategoriaController::class, 'index'])->name('index');
    Route::get('/create',       [CategoriaController::class, 'create'])->name('create');
    Route::post('/',            [CategoriaController::class, 'store'])->name('store');
    Route::get('/{categoria}/edit', [CategoriaController::class, 'edit'])->name('edit');
    Route::put('/{categoria}',  [CategoriaController::class, 'update'])->name('update');
    Route::delete('/{categoria}', [CategoriaController::class, 'destroy'])->name('destroy');
    Route::patch('/{categoria}/toggle-ativo', [CategoriaController::class, 'toggleAtivo'])->name('toggleAtivo');
});
// routes/web.php

Route::post('/demandas/importar-csv', [DemandaController::class, 'importCsv'])
    ->name('demanda.importCsv');

    // recebe JSON {mapping, rows} e salva
Route::post('/demandas/importar-mapeado', [DemandaController::class, 'importar'])
    ->name('demanda.importXls');

    // routes/web.php
Route::post('/demandas/importar', [\App\Http\Controllers\DemandaController::class, 'importarPlanilha'])
    ->name('demanda.importar');
Route::get('/demandas/export', [DemandaController::class, 'export'])->name('demanda.export');

    Route::delete('/demanda/arquivos/{arquivo}', [\App\Http\Controllers\DemandaController::class, 'destroyArquivo'])
    ->name('demanda.arquivo.destroy');
  Route::get('/calendar', [DemandaController::class, 'calendar'])
        ->name('calendar.index');

    Route::get('/calendar/events', [DemandaController::class, 'calendarEvents'])
        ->name('calendar.events');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/messages', [ChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/messages', [ChatController::class, 'store'])->name('chat.store');


Route::resource('secretaria', SecretariaController::class);
Route::get('/demandas/os/{demanda}', [DemandaController::class, 'os'])->name('demanda.os');


Route::post('/demandas/{demanda}/duplicar', [DemandaController::class, 'duplicar'])
    ->name('demanda.duplicar');

});
