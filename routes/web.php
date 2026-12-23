<?php

use App\Http\Controllers\FootballRadarController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\TextToSpeechController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IA\JarvisController;
use App\Http\Controllers\JobPostingController;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');

    Route::get('leads', [LeadController::class, 'index'])->name('leads.index');
    Route::get('jobs', [JobPostingController::class, 'index'])->name('jobs.index');
    Route::patch('jobs/{jobPosting}', [JobPostingController::class, 'update'])->name('jobs.update');
    Route::post('/jobs/fetch', [JobPostingController::class, 'fetch'])->name('jobs.fetch');
    Route::patch('leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::post('leads', [LeadController::class, 'store'])->name('leads.store');
    Route::post('leads/buscar', [LeadController::class, 'search'])->name('leads.search');
    Route::get('/leads/voice', [TextToSpeechController::class, 'index'])->name('leads.voice.index');
    Route::post('/leads/voice/generate', [TextToSpeechController::class, 'generate'])->name('leads.voice.generate');
    Route::delete('/leads/voice/{filename}', [TextToSpeechController::class, 'destroy'])->name('leads.voice.destroy');

    Route::prefix('radar-futbol')->name('radar-futbol.')->group(function () {
        Route::get('/', [FootballRadarController::class, 'index'])->name('index');
        Route::post('/recolectar', [FootballRadarController::class, 'recolectarAhora'])->name('recolectar');

        Route::post('/reglas', [FootballRadarController::class, 'storeRule'])->name('reglas.store');
        Route::patch('/reglas/{regla}', [FootballRadarController::class, 'updateRule'])->name('reglas.update');
        Route::delete('/reglas/{regla}', [FootballRadarController::class, 'destroyRule'])->name('reglas.destroy');

        Route::patch('/enlaces/{enlace}', [FootballRadarController::class, 'updateLink'])->name('enlaces.update');
        Route::delete('/enlaces/{enlace}', [FootballRadarController::class, 'destroyLink'])->name('enlaces.destroy');
    });
    Route::prefix('jarvis')->name('jarvis.')->group(function () {
        Route::get('/', [JarvisController::class, 'index'])->name('index');
        Route::post('/mensaje', [JarvisController::class, 'enviar_mensaje'])->name('mensaje');
        Route::post('/mensajes/{mensaje}/accion', [JarvisController::class, 'resolver_accion'])->name('mensajes.accion');
        Route::post('/memoria', [JarvisController::class, 'guardar_memoria'])->name('memoria');
        Route::delete('/conversaciones/{conversacion}', [JarvisController::class, 'eliminar_conversacion'])->name('conversaciones.destroy');
    });

});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
