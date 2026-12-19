<?php

use App\Http\Controllers\Web\ActiviteController;
use App\Http\Controllers\Web\AquaMapController;
use App\Http\Controllers\Web\AquaPredictController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\BassinController;
use App\Http\Controllers\Web\CampagneController;
use App\Http\Controllers\Web\CommercialController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\FournisseurController;
use App\Http\Controllers\Web\GlobalSearchController;
use App\Http\Controllers\Web\LotPoissonController;
use App\Http\Controllers\Web\NotificationCenterController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\MouvementStockController;
use App\Http\Controllers\Web\OperationFinanciereController;
use App\Http\Controllers\Web\OperationalPagesController;
use App\Http\Controllers\Web\PlatformController;
use App\Http\Controllers\Web\PasswordController;
use App\Http\Controllers\Web\RecolteController;
use App\Http\Controllers\Web\UserManagementController;
use App\Http\Controllers\Web\WaterQualityController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) return redirect()->route('login');
    $user = auth()->user();
    return $user->role === 'admin' && $user->exploitation_id === null
        ? redirect()->route('platform.dashboard')
        : redirect()->route('dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::get('/mot-de-passe-oublie', [PasswordController::class, 'requestForm'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [PasswordController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/mot-de-passe-reinitialiser/{token}', [PasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('/mot-de-passe-reinitialiser', [PasswordController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware(['auth', 'audit.activity'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/mot-de-passe', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/notifications', [NotificationCenterController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/lire-toutes', [NotificationCenterController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/lire', [NotificationCenterController::class, 'markRead'])->name('notifications.read');
    Route::get('/journal/export.csv', [AuditLogController::class, 'export'])->name('audit.export');
    Route::get('/journal', [AuditLogController::class, 'index'])->name('audit.index');

    Route::prefix('plateforme')->name('platform.')->middleware('platform.admin')->group(function () {
        Route::get('/', [PlatformController::class, 'dashboard'])->name('dashboard');
        Route::get('/utilisateurs', [PlatformController::class, 'users'])->name('users');
        Route::get('/configuration', [PlatformController::class, 'settings'])->name('settings');
        Route::put('/configuration', [PlatformController::class, 'saveSettings'])->name('settings.save');
        Route::get('/systeme', [PlatformController::class, 'system'])->name('system');
        Route::get('/exploitations', [PlatformController::class, 'exploitations'])->name('exploitations');
        Route::get('/exploitations/{exploitation}/modifier', [PlatformController::class, 'editExploitation'])->name('exploitations.edit');
        Route::put('/exploitations/{exploitation}', [PlatformController::class, 'updateExploitation'])->name('exploitations.update');
        Route::post('/exploitations', [PlatformController::class, 'storeExploitation'])->name('exploitations.store');
        Route::patch('/exploitations/{exploitation}/statut', [PlatformController::class, 'updateStatus'])->name('exploitations.status');
        Route::get('/exploitations/{exploitation}/utilisateurs', [UserManagementController::class, 'platformIndex'])->name('exploitation.users');
        Route::post('/exploitations/{exploitation}/utilisateurs', [UserManagementController::class, 'storePlatform'])->name('exploitation.users.store');
        Route::patch('/exploitations/{exploitation}/utilisateurs/{managedUser}', [UserManagementController::class, 'updatePlatformStatus'])->name('exploitation.users.status');
    });

    Route::middleware('active.exploitation')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::prefix('gestion')->name('operations.')->group(function () {
            Route::get('/aquamap', [AquaMapController::class, 'index'])->name('aquamap');
            Route::get('/previsions', AquaPredictController::class)->name('predict');
            Route::get('/aquamap/bassins/{bassin}', [AquaMapController::class, 'detail'])->name('aquamap.detail');
            Route::middleware('role:admin,responsable')->group(function () {
                Route::patch('/aquamap/bassins/{bassin}', [AquaMapController::class, 'update'])->name('aquamap.update');
            });
            Route::get('/recherche', GlobalSearchController::class)->name('search');
            Route::get('/bassins/create', [BassinController::class, 'create'])->name('bassins.create');
            Route::post('/bassins', [BassinController::class, 'store'])->name('bassins.store');
            Route::get('/bassins/{bassin}/edit', [BassinController::class, 'edit'])->name('bassins.edit');
            Route::put('/bassins/{bassin}', [BassinController::class, 'update'])->name('bassins.update');
            Route::delete('/bassins/{bassin}', [BassinController::class, 'destroy'])->name('bassins.destroy');

            Route::get('/campagnes/export.csv', [CampagneController::class, 'exportCsv'])->name('campagnes.export');
            Route::get('/campagnes/export/imprimer', [CampagneController::class, 'printReport'])->name('campagnes.print');
            Route::get('/campagnes/create', [CampagneController::class, 'create'])->name('campagnes.create');
            Route::post('/campagnes', [CampagneController::class, 'store'])->name('campagnes.store');
            Route::get('/campagnes/{campagne}', [CampagneController::class, 'show'])->name('campagnes.show');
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
            Route::get('/commercial', [CommercialController::class, 'index'])->name('commercial');
            Route::get('/commercial/factures/{facture}/imprimer', [CommercialController::class, 'printInvoice'])->name('commercial.invoices.print');
            Route::middleware('role:admin,responsable')->group(function () {
                Route::post('/commercial/clients', [CommercialController::class, 'storeClient'])->name('commercial.clients.store');
                Route::post('/commercial/commandes', [CommercialController::class, 'storeOrder'])->name('commercial.orders.store');
                Route::patch('/commercial/commandes/{commande}', [CommercialController::class, 'updateOrder'])->name('commercial.orders.update');
                Route::post('/commercial/factures/{facture}/paiements', [CommercialController::class, 'storePayment'])->name('commercial.payments.store');
            });
            Route::get('/finances/create', [OperationFinanciereController::class, 'create'])->name('finances.create');
            Route::post('/finances', [OperationFinanciereController::class, 'store'])->name('finances.store');

            Route::get('/bassins', [OperationalPagesController::class, 'bassins'])->name('bassins');
            Route::get('/campagnes', [OperationalPagesController::class, 'campagnes'])->name('campagnes');
            Route::get('/activites', [OperationalPagesController::class, 'activites'])->name('activites');
            Route::get('/stocks', [OperationalPagesController::class, 'stocks'])->name('stocks');
            Route::middleware('role:admin,responsable')->group(function () {
                Route::get('/fournisseurs', [FournisseurController::class, 'index'])->name('fournisseurs');
                Route::post('/fournisseurs', [FournisseurController::class, 'store'])->name('fournisseurs.store');
                Route::patch('/fournisseurs/{fournisseur}', [FournisseurController::class, 'updateStatus'])->name('fournisseurs.status');
            });
            Route::get('/alertes', [OperationalPagesController::class, 'alertes'])->name('alertes');
            Route::patch('/alertes/{alerte}/resoudre', [WaterQualityController::class, 'resolveAlert'])->name('alertes.resolve');
            Route::get('/qualite/mesures/export.csv', [WaterQualityController::class, 'exportMeasurementsCsv'])->name('water.measurements.export');
            Route::get('/qualite/mesures', [WaterQualityController::class, 'measurements'])->name('water.measurements');
            Route::post('/qualite/mesures', [WaterQualityController::class, 'storeMeasurement'])->name('water.measurements.store');
            Route::get('/qualite/seuils', [WaterQualityController::class, 'thresholds'])->name('water.thresholds');
            Route::post('/qualite/seuils', [WaterQualityController::class, 'storeThreshold'])->name('water.thresholds.store');
            Route::get('/qualite/capteurs', [WaterQualityController::class, 'sensors'])->name('water.sensors');
            Route::post('/qualite/capteurs', [WaterQualityController::class, 'storeSensor'])->name('water.sensors.store');
            Route::patch('/qualite/capteurs/{capteur}', [WaterQualityController::class, 'updateSensor'])->name('water.sensors.update');
            Route::post('/qualite/capteurs/{capteur}/secret', [WaterQualityController::class, 'rotateSensorSecret'])->name('water.sensors.secret.rotate');
            Route::patch('/qualite/capteurs/{capteur}/secret/revoquer', [WaterQualityController::class, 'revokeSensorSecret'])->name('water.sensors.secret.revoke');
            Route::get('/recoltes', [OperationalPagesController::class, 'recoltes'])->name('recoltes');
            Route::get('/finances', [OperationalPagesController::class, 'finances'])->name('finances');
            Route::get('/utilisateurs', [UserManagementController::class, 'tenantIndex'])->name('users');
            Route::post('/utilisateurs', [UserManagementController::class, 'storeTenant'])->name('users.store');
            Route::patch('/utilisateurs/{managedUser}', [UserManagementController::class, 'updateTenantStatus'])->name('users.status');
        });
    });
});
