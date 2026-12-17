<?php

use App\Http\Controllers\Web\ActiviteController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BassinController;
use App\Http\Controllers\Web\CampagneController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LotPoissonController;
use App\Http\Controllers\Web\MouvementStockController;
use App\Http\Controllers\Web\OperationFinanciereController;
use App\Http\Controllers\Web\OperationalPagesController;
use App\Http\Controllers\Web\RecolteController;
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

        Route::get('/activites/create', [ActiviteController::class, 'create'])->name('activites.create');
        Route::post('/activites', [ActiviteController::class, 'store'])->name('activites.store');
        Route::get('/stocks/mouvements/create', [MouvementStockController::class, 'create'])->name('stocks.mouvements.create');
        Route::post('/stocks/mouvements', [MouvementStockController::class, 'store'])->name('stocks.mouvements.store');
        Route::get('/recoltes/create', [RecolteController::class, 'create'])->name('recoltes.create');
        Route::post('/recoltes', [RecolteController::class, 'store'])->name('recoltes.store');
        Route::get('/finances/create', [OperationFinanciereController::class, 'create'])->name('finances.create');
        Route::post('/finances', [OperationFinanciereController::class, 'store'])->name('finances.store');

        Route::get('/bassins', [OperationalPagesController::class, 'bassins'])->name('bassins');
        Route::get('/campagnes', [OperationalPagesController::class, 'campagnes'])->name('campagnes');
        Route::get('/activites', [OperationalPagesController::class, 'activites'])->name('activites');
        Route::get('/stocks', [OperationalPagesController::class, 'stocks'])->name('stocks');
        Route::get('/alertes', [OperationalPagesController::class, 'alertes'])->name('alertes');
        Route::get('/recoltes', [OperationalPagesController::class, 'recoltes'])->name('recoltes');
        Route::get('/finances', [OperationalPagesController::class, 'finances'])->name('finances');
    });
});
