<?php

use App\Http\Controllers\Tenant\ReconductionController;
use App\Models\ProgrammaticReconduction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Un dictamen de reconducción sólo lo tocan Planeación y quien lo solicitó, y
 * sus items sólo pueden ser actividades del área del dictamen.
 */
beforeEach(function () {
    Schema::disableForeignKeyConstraints();
    foreach (Schema::getTables() as $tabla) {
        Schema::drop($tabla['name']);
    }
    $tenant = array_values(array_filter(
        glob(base_path('database/migrations/tenant/*.php')),
        fn ($f) => ! str_contains($f, 'replace_string_codes_with_ids_in_administrative_units')
    ));
    Artisan::call('migrate', ['--force' => true, '--realpath' => true, '--path' => $tenant]);
    $ejercicio = DB::table('fiscal_years')->insertGetId(['year' => 2026]);
    $tema = DB::table('development_themes')->insertGetId([
        'name' => 'Tema', 'development_axis_id' => DB::table('development_axes')->insertGetId(['name' => 'Eje']),
    ]);
    $unidad = fn (string $nombre) => DB::table('administrative_units')->insertGetId([
        'name' => $nombre, 'fiscal_year_id' => $ejercicio,
        'department_id' => DB::table('departments')->insertGetId(['name' => $nombre, 'fiscal_year_id' => $ejercicio]),
    ]);
    $this->unidadPropia = $unidad('Propia');
    $this->unidadAjena = $unidad('Ajena');
    $actividad = fn (int $unidad) => DB::table('substantive_activities')->insertGetId([
        'administrative_unit_id' => $unidad, 'development_theme_id' => $tema,
        'name' => 'Actividad', 'measurement_unit' => 'Informe',
    ]);
    $this->actividadPropia = $actividad($this->unidadPropia);
    $this->actividadAjena = $actividad($this->unidadAjena);

    $this->enlace = User::create(['name' => 'Enlace', 'email' => 'e@example.test', 'password' => 'x']);
    $this->extrano = User::create(['name' => 'Otro', 'email' => 'o@example.test', 'password' => 'x']);
    $this->planeacion = User::create(['name' => 'Planeación', 'email' => 'p@example.test', 'password' => 'x']);
    $this->planeacion->assignRole(Role::create(['name' => 'PMD-Planeación', 'guard_name' => 'web']));

    $this->dictamen = fn (int $status) => ProgrammaticReconduction::create([
        'administrative_unit_id' => $this->unidadPropia, 'document_number' => 'UIPPE-R-' . $status,
        'requested_date' => '2026-12-03', 'quarter' => 4, 'requested_by' => $this->enlace->id, 'status' => $status,
    ]);

    $this->items = fn (int $actividad) => Request::create('/', 'PUT', ['items' => [[
        'substantive_activity_id' => $actividad, 'new_schedule' => ['jan' => 1], 'justification' => 'x',
    ]]]);

    // Las respuestas redirigen a rutas con nombre.
    Route::get('/reconducciones', fn () => '')->name('reconductions.index');
});

function codigo(callable $accion): int
{
    try {
        $accion();
    } catch (HttpException $e) {
        return $e->getStatusCode();
    }

    return 200;
}

it('no deja a otro usuario editar, enviar ni descargar un dictamen ajeno', function () {
    $borrador = ($this->dictamen)(0);
    $aprobado = ($this->dictamen)(2);
    $c = app(ReconductionController::class);
    Auth::login($this->extrano);

    expect(codigo(fn () => $c->edit($borrador)))->toBe(403)
        ->and(codigo(fn () => $c->update(($this->items)($this->actividadPropia), $borrador)))->toBe(403)
        ->and(codigo(fn () => $c->sendToValidation(Request::create('/', 'POST'), $borrador)))->toBe(403)
        ->and(codigo(fn () => $c->generatePdf($aprobado)))->toBe(403);

    expect($borrador->fresh()->status)->toBe(0)
        ->and($borrador->items()->count())->toBe(0);
});

it('deja al solicitante y a Planeación guardar y enviar el borrador', function () {
    $c = app(ReconductionController::class);

    Auth::login($this->enlace);
    $propio = ($this->dictamen)(0);
    $c->update(($this->items)($this->actividadPropia), $propio);
    expect($propio->items()->count())->toBe(1);
    $c->sendToValidation(Request::create('/', 'POST'), $propio);
    expect($propio->fresh()->status)->toBe(1);

    Auth::login($this->planeacion);
    $otro = ($this->dictamen)(0);
    $c->update(($this->items)($this->actividadPropia), $otro);
    expect($otro->items()->count())->toBe(1);
});

it('rechaza items con actividades de otra área', function () {
    $borrador = ($this->dictamen)(0);
    Auth::login($this->enlace);

    expect(fn () => app(ReconductionController::class)->update(($this->items)($this->actividadAjena), $borrador))
        ->toThrow(ValidationException::class);
    expect(fn () => app(ReconductionController::class)->sendToValidation(($this->items)($this->actividadAjena), $borrador))
        ->toThrow(ValidationException::class);

    expect($borrador->items()->count())->toBe(0)
        ->and($borrador->fresh()->status)->toBe(0);
});

it('ya no expone el registro público', function () {
    expect(Route::has('register'))->toBeFalse();
});
