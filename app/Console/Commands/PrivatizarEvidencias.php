<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Saca las evidencias del disco público.
 *
 * Se guardaban en `storage/tenant<id>/app/public/evidencias/`, que es la raíz
 * que `TenantAssetsController` de stancl sirve por `/tenancy/assets/...` sin
 * pedir sesión: bastaba conocer la ruta del archivo para abrirlo. Este comando
 * las pasa a `storage/tenant<id>/app/evidencias/`, fuera de esa raíz, donde sólo
 * las alcanza la ruta autenticada.
 *
 * `evidence_path` no cambia. Lo que cambia es el disco desde el que se lee, así
 * que no hay nada que migrar en la base de datos.
 *
 * Simula por omisión. Mueve archivo por archivo con `rename`, que dentro del
 * mismo sistema de archivos es instantáneo y no necesita espacio extra, y si la
 * verificación posterior falla, devuelve todo a su lugar.
 */
class PrivatizarEvidencias extends Command
{
    protected $signature = 'evidencias:privatizar
        {--tenant= : Identificador del inquilino (obligatorio)}
        {--aplicar : Mueve los archivos; sin esta bandera sólo simula}';

    protected $description = 'Mueve las evidencias del disco público al privado, fuera del alcance de /tenancy/assets';

    public function handle(): int
    {
        $tenantId = (string) $this->option('tenant');

        if ($tenantId === '') {
            $this->error('Falta --tenant. Este comando toca el almacenamiento de un inquilino concreto.');

            return self::FAILURE;
        }

        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            $this->error("No existe el inquilino [{$tenantId}].");

            return self::FAILURE;
        }

        tenancy()->initialize($tenant);

        $origen = storage_path('app/public/evidencias');
        $destino = storage_path('app/evidencias');

        $registrados = DB::table('monthly_progress_reports')
            ->whereNotNull('evidence_path')
            ->pluck('evidence_path')
            ->unique()
            ->values();

        $archivos = $this->archivosBajo($origen);

        $this->info("Inquilino [{$tenantId}]");
        $this->dato('origen', $origen);
        $this->dato('destino', $destino);
        $this->dato('archivos en el disco público', count($archivos));
        $this->dato('rutas registradas en la base', $registrados->count());

        // Una ruta registrada cuyo archivo ya no existe no impide la mudanza,
        // pero conviene saber cuántas son antes y no descubrirlas después.
        $yaMovidos = 0;
        $perdidos = [];

        // Las que sí tienen archivo ahora son las únicas que se pueden exigir
        // después de mover. Una ruta que ya venía huérfana no es una falla que
        // haya causado la mudanza, y no debe abortarla.
        $exigibles = [];

        foreach ($registrados as $ruta) {
            if (is_file("{$origen}/" . $this->sinPrefijo($ruta))) {
                $exigibles[] = $ruta;

                continue;
            }

            if (is_file("{$destino}/" . $this->sinPrefijo($ruta))) {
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

        // Archivos sin registro en la base. Se mueven igual: siguen siendo
        // documentos del municipio expuestos por la misma puerta.
        $conocidos = $registrados->map(fn ($r) => $this->sinPrefijo($r))->flip();
        $huerfanos = array_filter($archivos, fn (string $rel) => ! $conocidos->has($rel));

        if ($huerfanos !== []) {
            $this->dato('archivos sin reporte asociado', count($huerfanos));
        }

        if ($archivos === []) {
            $this->newLine();
            $this->info('No queda nada en el disco público. Nada que hacer.');

            return self::SUCCESS;
        }

        if (! $this->option('aplicar')) {
            $this->newLine();
            $this->comment('Simulación. Vuelve a correrlo con --aplicar para mover los archivos.');

            return self::SUCCESS;
        }

        $movidos = $this->mover($origen, $destino, $archivos);

        if (count($movidos) !== count($archivos)) {
            $this->error('Falló la mudanza de ' . (count($archivos) - count($movidos)) . ' archivos. Regresando todo a su lugar.');
            $this->deshacer($origen, $destino, $movidos);

            return self::FAILURE;
        }

        $faltantes = $this->verificar($destino, $exigibles);

        if ($faltantes !== []) {
            $this->error('Tras mover, ' . count($faltantes) . ' rutas de la base no aparecen en el destino. Regresando todo a su lugar.');
            $this->deshacer($origen, $destino, $movidos);

            return self::FAILURE;
        }

        $this->limpiarDirectoriosVacios($origen);

        $this->newLine();
        $this->info('Movidos ' . count($movidos) . ' archivos. El disco público ya no sirve evidencias.');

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

            if (! is_dir($carpeta) && ! mkdir($carpeta, 0755, true) && ! is_dir($carpeta)) {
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
     * Cada ruta que tenía archivo antes de mover debe tenerlo después, y el
     * disco privado debe encontrarla con el `evidence_path` tal cual está en la
     * base — que es como la va a pedir la ruta autenticada.
     *
     * @param  list<string>  $exigibles
     * @return list<string>
     */
    private function verificar(string $destino, array $exigibles): array
    {
        $faltantes = [];

        foreach ($exigibles as $ruta) {
            if (! is_file("{$destino}/" . $this->sinPrefijo($ruta))) {
                $faltantes[] = $ruta;

                continue;
            }

            if (! Storage::disk('local')->exists($ruta)) {
                $faltantes[] = $ruta;
            }
        }

        return $faltantes;
    }

    /** @param  list<string>  $movidos */
    private function deshacer(string $origen, string $destino, array $movidos): void
    {
        foreach ($movidos as $rel) {
            $carpeta = dirname("{$origen}/{$rel}");

            if (! is_dir($carpeta)) {
                mkdir($carpeta, 0755, true);
            }

            @rename("{$destino}/{$rel}", "{$origen}/{$rel}");
        }

        $this->warn('Los archivos volvieron al disco público. Nada quedó a medias.');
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
