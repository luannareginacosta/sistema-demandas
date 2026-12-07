<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\AdministrativoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemandaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MunicipioController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\PrimeiroAcessoController;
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

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Área administrativa (só Master, com a senha do administrativo)
|--------------------------------------------------------------------------
| Link "Administrativo" no rodapé da tela de escolher o município: bases dos municípios com as
| demandas, Central de Atualizações e Cobranças. A senha é só do administrativo (não é a do login):
| fica em sgd_configuracoes (database/sql/2026-11-26-administrativo.sql) e é definida no
| servidor com "php artisan sgd:senha-administrativo". Vale 30 minutos sem uso.
*/
Route::middleware(['auth', 'master'])->prefix('administrativo')->name('administrativo.')->group(function () {
    Route::get('/', [AdministrativoController::class, 'index'])->name('index'); // bloqueada: pede a senha
    Route::post('/entrar', [AdministrativoController::class, 'entrar'])->name('entrar');
    Route::post('/bloquear', [AdministrativoController::class, 'bloquear'])->name('bloquear');
    Route::post('/trocar-senha', [AdministrativoController::class, 'trocarSenha'])->middleware('administrativo')->name('trocar-senha');
});

// Bases dos municípios (gestão), dentro da área administrativa. Base nova: pela Implantação de município.
Route::middleware(['auth', 'master', 'administrativo'])->group(function () {
    Route::resource('clientes', ClienteController::class)->only(['index', 'create', 'edit', 'update']);
    Route::post('clientes/{cliente}/vincular', [ClienteController::class, 'vincularUsuario'])->name('clientes.vincular');
    Route::post('clientes/{cliente}/usuarios/{user}/update-permissao', [ClienteController::class, 'updatePermissao'])->name('clientes.usuarios.update');
    Route::delete('clientes/{cliente}/usuarios/{user}/desvincular', [ClienteController::class, 'desvincularUsuario'])->name('clientes.usuarios.desvincular');
});

Route::middleware('auth')->group(function () {
    Route::get('/escolher-municipio', [AuthController::class, 'showEscolherMunicipio'])->name('municipio.escolher');
    Route::post('/selecionar-municipio/{cliente}', [AuthController::class, 'selecionarMunicipio'])->name('municipio.selecionar');
    Route::middleware('master')->prefix('implantacao')->name('primeiro-acesso.')->group(function () {
        Route::get('/', [PrimeiroAcessoController::class, 'create'])->name('create');
        Route::post('/', [PrimeiroAcessoController::class, 'store'])->name('store');
    });

Route::middleware('cliente.selecionado')->group(function () {
    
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
Route::get('/dashboard/relatorio', [DashboardController::class,'relatorio'])->name('dashboard.relatorio');
Route::get('/dashboard/data', [DashboardController::class,'data'])->name('dashboard.data');

Route::get('/support', function () {
    return view('pages.support');
})->name('support');
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/search', [HomeController::class, 'search'])->name('search');

    // Users
    Route::resource('users', UserController::class)->except(['show']);
    Route::get('users/logados', [UserController::class, 'logados'])->name('users.logados');
    Route::patch('users/{user}/permissao', [UserController::class, 'updatePermissao'])->name('users.permissao');

  Route::resource('setor', SetorController::class);

    // Alternar ativo/inativo
    Route::patch('setor/{setor}/toggle-ativo', [SetorController::class, 'toggleAtivo'])
        ->name('setor.toggleAtivo');

        Route::resource('solicitante', SolicitanteController::class);

Route::resource('demanda', DemandaController::class)->middleware('auth');
Route::get('/demandas/mapa', [DemandaController::class, 'mapa'])->name('demanda.mapa');
Route::post('/demandas/geocodificar', [DemandaController::class, 'geocodificarPendentes'])->name('demanda.geocodificar-pendentes');
Route::post('/demandas/{demanda}/geocodificar', [DemandaController::class, 'geocodificar'])->name('demanda.geocodificar');
Route::post('/demandas/localizar-endereco', [DemandaController::class, 'localizarEndereco'])
    ->middleware('throttle:20,1')
    ->name('demanda.localizar-endereco');
Route::post('/demandas/sugerir-enderecos', [DemandaController::class, 'sugerirEnderecos'])
    ->middleware('throttle:60,1')
    ->name('demanda.sugerir-enderecos');
Route::post('/demandas/detalhar-local', [DemandaController::class, 'detalharLocal'])
    ->middleware('throttle:30,1')
    ->name('demanda.detalhar-local');
 
    // Workflow
Route::post('/demanda/{demanda}/iniciar', [DemandaController::class, 'iniciar'])->name('demanda.iniciar');

Route::post('demanda/{demanda}/encaminhar', [DemandaController::class, 'encaminhar'])->name('demanda.encaminhar');
Route::post('demanda/{demanda}/pausar',      [DemandaController::class, 'pausar'])->name('demanda.pausar');
Route::post('demanda/{demanda}/concluir',    [DemandaController::class, 'concluir'])->name('demanda.concluir');

// AJAX
Route::get('ajax/responsaveis-by-setor', [DemandaController::class, 'responsaveisBySetor'])->name('ajax.responsaveis.bySetor');

Route::get('/demandas/{demanda}/os', [DemandaController::class, 'imprimirOS'])
    ->name('demanda.imprimir-os');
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
});
