<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * Portada del dominio central.
 *
 * Va atada a cada dominio central en lugar de registrarse suelta porque
 * `routes/tenant.php` también declara `/`, se carga después y, al compartir
 * método y URI, sobrescribe la entrada de esta tabla. Esa ruta trae
 * `PreventAccessFromCentralDomains`, así que el dominio raíz terminaba
 * respondiendo 404. Con `->domain()` las dos rutas conviven: la del inquilino
 * sólo se alcanza cuando el anfitrión no es ninguno de éstos.
 */
foreach (config('tenancy.central_domains', []) as $i => $dominioCentral) {
    $ruta = Route::domain($dominioCentral)->get('/', fn () => view('sitio.inicio'));

    // El nombre se pone una sola vez: repetirlo haría que `route('sitio.inicio')`
    // apuntara al último dominio de la lista, que es `localhost`.
    if ($i === 0) {
        $ruta->name('sitio.inicio');
    }
}
