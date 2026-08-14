<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    Route::get('/', function () {
        return Inertia\Inertia::render('Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'laravelVersion' => Illuminate\Foundation\Application::VERSION,
            'phpVersion' => PHP_VERSION,
            'tenantId' => tenant('id'),
        ]);
    });

    Route::get('/dashboard', [App\Http\Controllers\Tenant\DashboardController::class, 'index'])
        ->middleware(['auth', 'verified'])
        ->name('dashboard');

    // Consulta pública del avance programático. Sin sesión: es el mecanismo de
    // acceso ciudadano a la información del ejercicio. Con throttle porque es
    // un endpoint abierto que agrega miles de registros en cada cálculo.
    Route::prefix('transparencia')->name('public.progress.')->middleware('throttle:60,1')->group(function () {
        Route::get('/', [App\Http\Controllers\Tenant\PublicProgressController::class, 'index'])->name('index');
        Route::get('/dependencia/{department}', [App\Http\Controllers\Tenant\PublicProgressController::class, 'show'])->name('department');
    });

    // Public Auditor Verification Route (Phase 17-A)
    Route::get('/auditar/ramt/{folio}', [App\Http\Controllers\Tenant\ActivityWorkflowController::class, 'verifyRamt'])->name('activities.ramt.verify');

    // La evidencia que ampara la constancia se ve en la página del folio. Sale
    // del disco privado y sólo por aquí: la ruta comprueba que el reporte sea
    // de la dependencia y del trimestre de ese folio. Con throttle porque es
    // abierta y sirve archivos.
    Route::get('/auditar/ramt/{folio}/evidencia/{report}', [App\Http\Controllers\Tenant\ActivityWorkflowController::class, 'verifyRamtEvidence'])
        ->middleware('throttle:120,1')
        ->name('activities.ramt.verify.evidence');

    Route::middleware('auth')->group(function () {
        Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [App\Http\Controllers\ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::middleware(['role:Super-Admin|PMD-Planeación'])->group(function () {
            Route::resource('users', App\Http\Controllers\UserController::class);
            
            if (file_exists(base_path('routes/premium.php'))) {
                require base_path('routes/premium.php');
            }
        });

        // Core Operativo: Actividades y Seguimiento
        Route::prefix('actividades')->group(function () {
            Route::get('/', [App\Http\Controllers\Tenant\ActivityWorkflowController::class, 'index'])->name('activities.index');
            Route::get('/dependencia/{department}', [App\Http\Controllers\Tenant\ActivityWorkflowController::class, 'showDepartment'])->name('activities.department.show');
            Route::get('/area/{administrativeUnit}', [App\Http\Controllers\Tenant\ActivityWorkflowController::class, 'showArea'])->name('activities.area.show');
            Route::post('/progreso/{activity}', [App\Http\Controllers\Tenant\ActivityWorkflowController::class, 'storeProgress'])->name('activities.progress.store');
            Route::post('/progreso-validar/{report}', [App\Http\Controllers\Tenant\ActivityWorkflowController::class, 'validateProgress'])->name('activities.progress.validate');

            // La evidencia se entrega aquí, con sesión y comprobación de
            // dependencia. Antes vivía en el disco público y la servía
            // TenantAssetsController sin pedir nada.
            Route::get('/evidencia/{report}', [App\Http\Controllers\Tenant\ActivityWorkflowController::class, 'showEvidence'])->name('activities.evidence');

            // Phase 14.2: Descarga RAMT (Departamental)
            Route::get('/departamento/ramt-acuse/{quarter}', [App\Http\Controllers\Tenant\ActivityWorkflowController::class, 'downloadRamt'])->name('activities.ramt.download');

            // Phase 16: Admin Schedule Matrix Editor (Super-Admin & PMD only)
            Route::middleware(['role:Super-Admin|PMD-Planeación'])->group(function () {
                Route::get('/administrar', [App\Http\Controllers\Tenant\ActivityWorkflowController::class, 'adminManage'])->name('activities.manage.index');
                Route::put('/administrar-update/{schedule}', [App\Http\Controllers\Tenant\ActivityWorkflowController::class, 'adminUpdateSchedule'])->name('activities.manage.update');
            });
        });

        // Ajustes Exclusivos (Role: Super-Admin)
        Route::middleware(['role:Super-Admin'])->prefix('ajustes/premium')->name('premium.')->group(function () {
            Route::get('/configuracion', [App\Http\Controllers\Tenant\MunicipalConfigurationController::class, 'edit'])->name('configuration.edit');
            Route::post('/configuracion', [App\Http\Controllers\Tenant\MunicipalConfigurationController::class, 'update'])->name('configuration.update');
        });

        // Ajustes (Role: Super-Admin & PMD-Planeación)
        Route::middleware(['role:Super-Admin|PMD-Planeación'])->prefix('ajustes')->group(function () {
            Route::prefix('descargas')->name('downloads.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Tenant\ExportController::class, 'index'])->name('index');
                Route::get('/actividades', [\App\Http\Controllers\Tenant\ExportController::class, 'exportActivities'])->name('activities');
            });

            Route::prefix('dependencias')->name('departments.')->group(function () {
                Route::get('/', [App\Http\Controllers\Tenant\DepartmentController::class, 'index'])->name('index');
                Route::post('/', [App\Http\Controllers\Tenant\DepartmentController::class, 'store'])->name('store');
                Route::put('/{department}', [App\Http\Controllers\Tenant\DepartmentController::class, 'update'])->name('update');
                Route::delete('/{department}', [App\Http\Controllers\Tenant\DepartmentController::class, 'destroy'])->name('destroy');
            });
            
            Route::prefix('areas')->name('areas.')->group(function () {
                Route::post('/', [App\Http\Controllers\Tenant\DepartmentController::class, 'storeArea'])->name('store');
                Route::put('/{area}', [App\Http\Controllers\Tenant\DepartmentController::class, 'updateArea'])->name('update');
                Route::post('/{area}/move', [App\Http\Controllers\Tenant\DepartmentController::class, 'moveArea'])->name('move');
                
                Route::get('/{area}/actividades', [App\Http\Controllers\Tenant\AreaActivityController::class, 'index'])->name('activities.index');
                Route::post('/{area}/actividades', [App\Http\Controllers\Tenant\AreaActivityController::class, 'store'])->name('activities.store');
                Route::put('/{area}/actividades/{activity}', [App\Http\Controllers\Tenant\AreaActivityController::class, 'update'])->name('activities.update');
                Route::delete('/{area}/actividades/{activity}', [App\Http\Controllers\Tenant\AreaActivityController::class, 'destroy'])->name('activities.destroy');
            });
        });

        // Capacitación y reporte de composición por sexo
        Route::middleware(['role:Super-Admin|PMD-Planeación'])->group(function () {
            Route::prefix('capacitaciones')->name('trainings.')->group(function () {
                Route::get('/', [App\Http\Controllers\Tenant\TrainingController::class, 'index'])->name('index');
                Route::post('/', [App\Http\Controllers\Tenant\TrainingController::class, 'store'])->name('store');
                Route::get('/{training}', [App\Http\Controllers\Tenant\TrainingController::class, 'show'])->name('show');
                Route::delete('/{training}', [App\Http\Controllers\Tenant\TrainingController::class, 'destroy'])->name('destroy');
                Route::post('/{training}/asistentes', [App\Http\Controllers\Tenant\TrainingController::class, 'storeAttendee'])->name('attendees.store');
                Route::delete('/{training}/asistentes/{attendee}', [App\Http\Controllers\Tenant\TrainingController::class, 'destroyAttendee'])->name('attendees.destroy');
            });

            Route::prefix('reportes/composicion-por-sexo')->name('reports.gender.')->group(function () {
                Route::get('/', [App\Http\Controllers\Tenant\GenderReportController::class, 'index'])->name('index');
                Route::get('/pdf', [App\Http\Controllers\Tenant\GenderReportController::class, 'pdf'])->name('pdf');
            });
        });

        // Reconducciones OSFEM
        Route::prefix('reconducciones')->name('reconductions.')->group(function () {
            Route::get('/', [App\Http\Controllers\Tenant\ReconductionController::class, 'index'])->name('index');
            Route::post('/', [App\Http\Controllers\Tenant\ReconductionController::class, 'store'])->name('store');
            Route::get('/{reconduction}/edit', [App\Http\Controllers\Tenant\ReconductionController::class, 'edit'])->name('edit');
            Route::put('/{reconduction}', [App\Http\Controllers\Tenant\ReconductionController::class, 'update'])->name('update');
            Route::post('/{reconduction}/submit', [App\Http\Controllers\Tenant\ReconductionController::class, 'sendToValidation'])->name('submit');
            Route::post('/{reconduction}/approve', [App\Http\Controllers\Tenant\ReconductionController::class, 'approveReconduction'])->name('approve');
            Route::delete('/{reconduction}', [App\Http\Controllers\Tenant\ReconductionController::class, 'destroy'])->name('destroy');
            
            // OSFEM PDF Download Route
            Route::get('/{reconduction}/dictamen-pdf', [App\Http\Controllers\Tenant\ReconductionController::class, 'generatePdf'])->name('pdf');
        });
    });

        // Phase 15: Directorio de Titulares
        Route::middleware(['role:Super-Admin|PMD-Planeación|Enlace-Dependencia'])->group(function () {
            Route::get('/directorio', [App\Http\Controllers\Tenant\HolderDirectoryController::class, 'index'])->name('directory.index');
            Route::post('/directorio/upsert', [App\Http\Controllers\Tenant\HolderDirectoryController::class, 'upsert'])->name('directory.upsert');
        });

    require __DIR__.'/auth.php';
});
