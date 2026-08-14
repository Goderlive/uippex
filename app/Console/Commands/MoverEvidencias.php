<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Mueve las evidencias entre el disco público y el privado de un inquilino.
 *
 * Son las dos caras de la misma mudanza:
 *
 * - `--destino=privado` las saca de `storage/tenant<id>/app/public/evidencias/`,
 *   que es la raíz que `TenantAssetsController` de stancl sirve por
 *   `/tenancy/assets/...` sin pedir sesión, y las deja en
 *   `storage/tenant<id>/app/evidencias/`, donde sólo las alcanza la ruta
 *   autenticada. Mueve todo lo que encuentra, tenga reporte o no: un archivo sin
 *   fila en la base sigue estando igual de expuesto.
 *
 * - `--destino=publico` las devuelve al disco público, para que la constancia
 *   por folio pueda mostrarlas. Aquí sí distingue: sólo mueve las rutas que
 *   algún reporte referencia. Publicar un archivo que ninguna pantalla enseña no
 *   le sirve a nadie y sí lo deja descargable, así que los huérfanos se quedan
 *   en el disco privado.
 *
 * `evidence_path` no cambia en ninguna dirección. Lo que cambia es el disco
 * desde el que se lee, así que no hay nada que migrar en la base de datos.
 *
 * Simula por omisión. Mueve archivo por archivo con `rename`, que dentro del
 * mismo sistema de archivos es instantáneo y no necesita espacio extra, y si la
 * verificación posterior falla, devuelve todo a su lugar.
 */
class MoverEvidencias extends Command
{
    protected $signature = 'evidencias:mover
        {--tenant= : Identificador del inquilino (obligatorio)}
        {--destino= : publico o privado (obligatorio)}
        {--aplicar : Mueve los archivos; sin esta bandera sólo simula}';

    protected $description = 'Mueve las evidencias de un inquilino entre el disco público y el privado';

    public function handle(): int
    {
        $tenantId = (string) $this->option('tenant');
        $destino = (string) $this->option('destino');

        if ($tenantId === '') {
            $this->error('Falta --tenant. Este comando toca el almacenamiento de un inquilino concreto.');

            return self::FAILURE;
        }

        if (! in_array($destino, ['publico', 'privado'], true)) {
            $this->error('Falta --destino. Tiene que ser "publico" o "privado".');

            return self::FAILURE;
        }

        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            $this->error("No existe el inquilino [{$tenantId}].");

            return self::FAILURE;
        }

        tenancy()->initialize($tenant);

        $publico = storage_path('app/public/evidencias');
        $privado = storage_path('app/evidencias');

        $aPublico = $destino === 'publico';

        $rutaOrigen = $aPublico ? $privado : $publico;
        $rutaDestino = $aPublico ? $publico : $privado;
        $discoDestino = $aPublico ? 'public' : 'local';

        $registrados = DB::table('monthly_progress_reports')
            ->whereNotNull('evidence_path')
            ->pluck('evidence_path')
            ->unique()
            ->values();

        $enOrigen = $this->archivosBajo($rutaOrigen);

        $this->info("Inquilino [{$tenantId}] \u{2192} disco " . ($aPublico ? 'público' : 'privado'));
        $this->dato('origen', $rutaOrigen);
        $this->dato('destino', $rutaDestino);
        $this->dato('archivos en el origen', count($enOrigen));
        $this->dato('rutas registradas en la base', $registrados->count());

        // Una ruta registrada cuyo archivo ya no existe no impide la mudanza,
        // pero conviene saber cuántas son antes y no descubrirlas después.
        $yaMovidos = 0;
        $perdidos = [];

        // Las que sí tienen archivo ahora son las únicas que se pueden exigir
        // después de mover. Una ruta que ya venía huérfana no es una falla que
        // haya causado la mudanza, y no debe abortarla.
        $exigibles = [];

        // Las registradas que todavía están en el origen: lo que hay que mover
        // cuando el destino es el disco público.
        $registradasEnOrigen = [];

        foreach ($registrados as $ruta) {
            $rel = $this->sinPrefijo($ruta);

            if (is_file("{$rutaOrigen}/{$rel}")) {
                $exigibles[] = $ruta;
                $registradasEnOrigen[] = $rel;

                continue;
            }

            if (is_file("{$rutaDestino}/{$rel}")) {
                $yaMovidos++;
                $exigibles[] = $ruta;

                continue;
            }

            $perdidos[] = $ruta;
        }

        if ($yaMovidos > 0) {
            $this->dato('ya estaban en el destino', $yaMovidos);
        }

        if ($perdidos !== []) {
            $this->warn('  ' . count($perdidos) . ' rutas registradas sin archivo en ningún lado:');
            foreach (array_slice($perdidos, 0, 5) as $ruta) {
                $this->line("    {$ruta}");
            }
        }

        // Archivos sin registro en la base. Hacia el disco privado se mueven
        // igual: siguen siendo documentos del municipio expuestos por la misma
        // puerta. Hacia el público se quedan: nadie los enseña, publicarlos sólo
        // los deja descargables.
        $conocidos = collect($registrados)->map(fn ($r) => $this->sinPrefijo($r))->flip();
        $huerfanos = array_values(array_filter($enOrigen, fn (string $rel) => ! $conocidos->has($rel)));

        if ($huerfanos !== []) {
            $this->dato(
                'archivos sin reporte asociado',
                count($huerfanos) . ($aPublico ? ' (se quedan en el disco privado)' : '')
            );
        }

        $archivos = $aPublico ? $registradasEnOrigen : $enOrigen;

        if ($archivos === []) {
            $this->newLine();
            $this->info('No hay nada que mover.');

            return self::SUCCESS;
        }

        $this->dato('archivos por mover', count($archivos));

        if (! $this->option('aplicar')) {
            $this->newLine();
            $this->comment('Simulación. Vuelve a correrlo con --aplicar para mover los archivos.');

            return self::SUCCESS;
        }

        $movidos = $this->mover($rutaOrigen, $rutaDestino, $archivos);

        if (count($movidos) !== count($archivos)) {
            $this->error('Falló la mudanza de ' . (count($archivos) - count($movidos)) . ' archivos. Regresando todo a su lugar.');
            $this->deshacer($rutaOrigen, $rutaDestino, $movidos);

            return self::FAILURE;
        }

        $faltantes = $this->verificar($rutaDestino, $discoDestino, $exigibles);

        if ($faltantes !== []) {
            $this->error('Tras mover, ' . count($faltantes) . ' rutas de la base no aparecen en el destino. Regresando todo a su lugar.');
            $this->deshacer($rutaOrigen, $rutaDestino, $movidos);

            return self::FAILURE;
        }

        // Sólo cuando el origen queda vacío. Con destino público los huérfanos
        // se quedan ahí, y su carpeta tiene que seguir existiendo.
        if ($huerfanos === []) {
            $this->limpiarDirectoriosVacios($rutaOrigen);
        }

        $this->newLine();
        $this->info('Movidos ' . count($movidos) . ' archivos al disco ' . ($aPublico ? 'público' : 'privado') . '.');

        return self::SUCCESS;
    }

    /** Alinea por caracteres, no por bytes: «público» mide 7, no 8. */
    private function dato(string $etiqueta, string|int $valor): void
    {
        $ancho = 38;
        $relleno = max(1, $ancho - mb_strlen($etiqueta));

        $this->line('  ' . $etiqueta . str_repeat(' ', $relleno) . $valor);
    }

    /**
     * Rutas relativas de todos los archivos bajo un directorio.
     *
     * @return list<string>
     */
    private function archivosBajo(string $raiz): array
    {
        if (! is_dir($raiz)) {
            return [];
        }

        $encontrados = [];

        $iterador = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($raiz, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterador as $archivo) {
            if ($archivo->isFile()) {
                $encontrados[] = ltrim(str_replace($raiz, '', $archivo->getPathname()), '/');
            }
        }

        sort($encontrados);

        return $encontrados;
    }

    /** `evidence_path` viene como "evidencias/3/x.jpg"; aquí se usa relativo a esa carpeta. */
    private function sinPrefijo(string $ruta): string
    {
        return preg_replace('#^evidencias/#', '', $ruta) ?? $ruta;
    }

    /**
     * @param  list<string>  $archivos
     * @return list<string> los que sí se movieron
     */
    private function mover(string $origen, string $destino, array $archivos): array
    {
        $movidos = [];
        $barra = $this->output->createProgressBar(count($archivos));
        $barra->start();

        foreach ($archivos as $rel) {
            $desde = "{$origen}/{$rel}";
            $hacia = "{$destino}/{$rel}";
            $carpeta = dirname($hacia);

            if (! $this->crearCarpeta($carpeta)) {
                break;
            }

            if (file_exists($hacia) || ! @rename($desde, $hacia)) {
                break;
            }

            $movidos[] = $rel;
            $barra->advance();
        }

        $barra->finish();
        $this->newLine();

        return $movidos;
    }

    /**
     * Crea una carpeta heredando dueño y grupo de la que ya existía arriba.
     *
     * El comando se corre como root, y `mkdir` deja las carpetas nuevas de
     * root: el servidor web es otro usuario y no podría escribir dentro. Una
     * evidencia nueva del mes que estrena carpeta fallaría al guardarse, y no
     * al moverse, así que el error aparecería días después y lejos de aquí.
     */
    private function crearCarpeta(string $carpeta): bool
    {
        if (is_dir($carpeta)) {
            return true;
        }

        // El ancestro más cercano que sí existe es el que dice de quién debe
        // ser todo lo que se cuelgue de él.
        $ancestro = $carpeta;
        $nuevas = [];

        while (! is_dir($ancestro)) {
            $nuevas[] = $ancestro;
            $padre = dirname($ancestro);

            if ($padre === $ancestro) {
                return false;
            }

            $ancestro = $padre;
        }

        if (! mkdir($carpeta, 0755, true) && ! is_dir($carpeta)) {
            return false;
        }

        $dueno = fileowner($ancestro);
        $grupo = filegroup($ancestro);

        foreach ($nuevas as $ruta) {
            if ($dueno !== false) {
                @chown($ruta, $dueno);
            }

            if ($grupo !== false) {
                @chgrp($ruta, $grupo);
            }
        }

        return true;
    }

    /**
     * Cada ruta que tenía archivo antes de mover debe tenerlo después, y el
     * disco de destino debe encontrarla con el `evidence_path` tal cual está en
     * la base — que es como la va a pedir la aplicación.
     *
     * @param  list<string>  $exigibles
     * @return list<string>
     */
    private function verificar(string $destino, string $disco, array $exigibles): array
    {
        $faltantes = [];

        foreach ($exigibles as $ruta) {
            if (! is_file("{$destino}/" . $this->sinPrefijo($ruta))) {
                $faltantes[] = $ruta;

                continue;
            }

            if (! Storage::disk($disco)->exists($ruta)) {
                $faltantes[] = $ruta;
            }
        }

        return $faltantes;
    }

    /** @param  list<string>  $movidos */
    private function deshacer(string $origen, string $destino, array $movidos): void
    {
        foreach ($movidos as $rel) {
            $this->crearCarpeta(dirname("{$origen}/{$rel}"));

            @rename("{$destino}/{$rel}", "{$origen}/{$rel}");
        }

        $this->warn('Los archivos volvieron a su disco de origen. Nada quedó a medias.');
    }

    private function limpiarDirectoriosVacios(string $raiz): void
    {
        if (! is_dir($raiz)) {
            return;
        }

        foreach (array_reverse(glob("{$raiz}/*", GLOB_ONLYDIR) ?: []) as $dir) {
            @rmdir($dir);
        }

        @rmdir($raiz);
    }
}
