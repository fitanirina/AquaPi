<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BassinController;
use App\Http\Controllers\Web\CampagneController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LotPoissonController;
use App\Http\Controllers\Web\OperationalPagesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('gestion')->name('operations.')->group(function () {
        Route::get('/bassins/create', [BassinController::class, 'create'])->name('bassins.create');
        Route::post('/bassins', [BassinController::class, 'store'])->name('bassins.store');
        Route::get('/bassins/{bassin}/edit', [BassinController::class, 'edit'])->name('bassins.edit');
        Route::put('/bassins/{bassin}', [BassinController::class, 'update'])->name('bassins.update');
        Route::delete('/bassins/{bassin}', [BassinController::class, 'destroy'])->name('bassins.destroy');

        Route::get('/campagnes/create', [CampagneController::class, 'create'])->name('campagnes.create');
        Route::post('/campagnes', [CampagneController::class, 'store'])->name('campagnes.store');
        Route::get('/campagnes/{campagne}/edit', [CampagneController::class, 'edit'])->name('campagnes.edit');
        Route::put('/campagnes/{campagne}', [CampagneController::class, 'update'])->name('campagnes.update');

        Route::get('/lots/create', [LotPoissonController::class, 'create'])->name('lots.create');
        Route::post('/lots', [LotPoissonController::class, 'store'])->name('lots.store');

        Route::get('/bassins', [OperationalPagesController::class, 'bassins'])->name('bassins');
        Route::get('/campagnes', [OperationalPagesController::class, 'campagnes'])->name('campagnes');
        Route::get('/activites', [OperationalPagesController::class, 'activites'])->name('activites');
        Route::get('/stocks', [OperationalPagesController::class, 'stocks'])->name('stocks');
        Route::get('/alertes', [OperationalPagesController::class, 'alertes'])->name('alertes');
        Route::get('/finances', [OperationalPagesController::class, 'finances'])->name('finances');
    });
});
