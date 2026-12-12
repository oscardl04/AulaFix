<?php

use App\Http\Controllers\AulaController;
use App\Http\Controllers\AutenticacionController;
use App\Http\Controllers\EquipamentoController;
use App\Http\Controllers\IncidenciaController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\SeguimentoIncidenciaController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    return redirect()->route($request->user() ? 'panel' : 'login');
});

Route::middleware('guest')->group(function () {
    Route::view('/acceso', 'autenticacion.acceso')->name('login');
    Route::post('/acceso', [AutenticacionController::class, 'entrar'])->name('acceso.entrar');
    Route::view('/rexistro', 'autenticacion.rexistro')->name('rexistro');
    Route::post('/rexistro', [AutenticacionController::class, 'rexistrar'])->name('rexistro.gardar');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/sair', [AutenticacionController::class, 'sair'])->name('sair');

    Route::get('/panel', function (Request $request) {
        return redirect()->route('panel.'.strtolower($request->user()->rol));
    })->middleware('rol:SOLICITANTE,TECNICO,ADMIN')->name('panel');

    Route::get('/panel/solicitante', PanelController::class)
        ->middleware('rol:SOLICITANTE')->name('panel.solicitante');
    Route::get('/panel/tecnico', PanelController::class)
        ->middleware('rol:TECNICO')->name('panel.tecnico');
    Route::get('/panel/admin', PanelController::class)
        ->middleware('rol:ADMIN')->name('panel.admin');

    Route::middleware('rol:SOLICITANTE')->group(function () {
        Route::get('/incidencias/nova', [IncidenciaController::class, 'create'])->name('incidencias.create');
        Route::post('/incidencias', [IncidenciaController::class, 'store'])->name('incidencias.store');
    });

    Route::middleware('rol:SOLICITANTE,TECNICO,ADMIN')->group(function () {
        Route::get('/aulas', [AulaController::class, 'index'])->name('aulas.index');
        Route::get('/equipamentos', [EquipamentoController::class, 'index'])->name('equipamentos.index');
        Route::get('/incidencias', [IncidenciaController::class, 'index'])->name('incidencias.index');
        Route::get('/incidencias/{incidencia}', [IncidenciaController::class, 'show'])
            ->whereNumber('incidencia')->name('incidencias.show');
        Route::post('/incidencias/{incidencia}/observacions', [SeguimentoIncidenciaController::class, 'observar'])
            ->whereNumber('incidencia')->name('incidencias.observar');
    });

    Route::patch('/incidencias/{incidencia}/estado', [SeguimentoIncidenciaController::class, 'cambiarEstado'])
        ->middleware('rol:ADMIN,TECNICO')->whereNumber('incidencia')->name('incidencias.estado');

    Route::middleware('rol:ADMIN')->group(function () {
        Route::get('/estatisticas', [PanelController::class, 'estatisticas'])->name('estatisticas');

        Route::post('/incidencias/{incidencia}/tecnicos', [SeguimentoIncidenciaController::class, 'asignar'])
            ->whereNumber('incidencia')->name('incidencias.asignar');
        Route::patch('/incidencias/{incidencia}/tecnicos/{tecnico}', [SeguimentoIncidenciaController::class, 'retirar'])
            ->whereNumber(['incidencia', 'tecnico'])->name('incidencias.retirar');

        Route::resource('usuarios', UsuarioController::class)
            ->parameters(['usuarios' => 'usuario'])->except(['show', 'destroy']);
        Route::patch('/usuarios/{usuario}/activo', [UsuarioController::class, 'actualizarActivo'])->name('usuarios.activo');

        Route::resource('aulas', AulaController::class)->except(['index', 'show']);
        Route::resource('equipamentos', EquipamentoController::class)
            ->parameters(['equipamentos' => 'equipamento'])->except(['index', 'show']);

        Route::patch('/aulas/{aula}/activo', [AulaController::class, 'actualizarActivo'])->name('aulas.activo');
        Route::patch('/equipamentos/{equipamento}/activo', [EquipamentoController::class, 'actualizarActivo'])
            ->name('equipamentos.activo');
    });
});
