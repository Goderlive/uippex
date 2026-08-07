<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Support\AcentosPerdidos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Repara los acentos que el importador TXT convirtió en espacio.
 *
 * Simula por omisión. Para escribir hay que pedirlo con --aplicar, y antes de
 * tocar nada deja en storage el valor anterior de cada registro, que es lo que
 * permite deshacer sin recurrir al respaldo de la base completa.
 */
class RepararAcentos extends Command
{
    protected $signature = 'datos:reparar-acentos
        {--tenant= : Identificador del inquilino (obligatorio)}
        {--aplicar : Escribe los cambios; sin esta bandera sólo simula}';

    protected $description = 'Reconstruye los acentos perdidos en nombres de actividades, áreas y dependencias';

    /** Columnas de texto libre que capturó el importador. */
    private const COLUMNAS = [
        'substantive_activities' => ['name', 'measurement_unit'],
        'administrative_units' => ['name'],
        'departments' => ['name'],
        'office_holders' => ['first_name', 'last_name', 'position_title'],
    ];

    public function handle(): int
    {
        $tenantId = (string) $this->option('tenant');

        if ($tenantId === '') {
            $this->error('Falta --tenant. Este comando escribe en la base de un inquilino concreto.');

            return self::FAILURE;
        }

        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            $this->error("No existe el inquilino [{$tenantId}].");

            return self::FAILURE;
        }

        tenancy()->initialize($tenant);

        $cambios = $this->recolectar();

        if ($cambios === []) {
            $this->info("Nada que reparar en [{$tenantId}].");

            return self::SUCCESS;
        }

        $invalidos = array_filter($cambios, fn (array $c) => ! $this->esSeguro($c['antes'], $c['despues']));

        if ($invalidos !== []) {
            $this->error('Abortado: ' . count($invalidos) . ' cambios alteran letras o números, no sólo acentos.');
            foreach (array_slice($invalidos, 0, 5) as $c) {
                $this->line("  {$c['antes']}\n  -> {$c['despues']}");
            }

            return self::FAILURE;
        }

        $this->resumir($cambios, $tenantId);

        if (! $this->option('aplicar')) {
            $this->newLine();
            $this->comment('Simulación. Vuelve a correrlo con --aplicar para escribir.');

            return self::SUCCESS;
        }

        $respaldo = $this->guardarRespaldo($cambios, $tenantId);
        $this->line("Valores anteriores guardados en: {$respaldo}");

        $escritos = $this->escribir($cambios);

        $this->newLine();
        $this->info("Escritos {$escritos} de " . count($cambios) . ' cambios.');

        if ($escritos !== count($cambios)) {
            $this->warn('Algunos registros cambiaron entre la lectura y la escritura y se dejaron intactos.');
        }

        return self::SUCCESS;
    }

    /**
     * @return list<array{tabla: string, columna: string, id: int, antes: string, despues: string}>
     */
    private function recolectar(): array
    {
        $cambios = [];

        foreach (self::COLUMNAS as $tabla => $columnas) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            foreach ($columnas as $columna) {
                if (! Schema::hasColumn($tabla, $columna)) {
                    continue;
                }

                DB::table($tabla)
                    ->select('id', $columna)
                    ->whereNotNull($columna)
                    ->orderBy('id')
                    ->chunk(500, function ($filas) use ($tabla, $columna, &$cambios) {
                        foreach ($filas as $fila) {
                            $antes = (string) $fila->{$columna};
                            $despues = (string) AcentosPerdidos::corregir($antes);

                            if ($despues !== $antes) {
                                $cambios[] = compact('tabla', 'columna') + [
                                    'id' => (int) $fila->id,
                                    'antes' => $antes,
                                    'despues' => $despues,
                                ];
                            }
                        }
                    });
            }
        }

        return $cambios;
    }

    /**
     * El texto viejo debe seguir siendo subsecuencia del nuevo una vez quitados
     * acentos y espacios, y los números no pueden moverse. Si algo de eso no se
     * cumple, la regla dejó de restaurar acentos y empezó a reescribir texto.
     */
    private function esSeguro(string $antes, string $despues): bool
    {
        $plano = static fn (string $s): string => str_replace(
            ' ',
            '',
            (string) Str::ascii($s)
        );

        $a = $plano($antes);
        $b = $plano($despues);

        $i = 0;
        foreach (mb_str_split($b) as $caracter) {
            if ($i < mb_strlen($a) && mb_substr($a, $i, 1) === $caracter) {
                $i++;
            }
        }

        if ($i !== mb_strlen($a)) {
            return false;
        }

        preg_match_all('/\d+/', $antes, $numerosAntes);
        preg_match_all('/\d+/', $despues, $numerosDespues);

        return $numerosAntes[0] === $numerosDespues[0];
    }

    /**
     * @param  list<array{tabla: string, columna: string, id: int, antes: string, despues: string}>  $cambios
     */
    private function resumir(array $cambios, string $tenantId): void
    {
        $porColumna = [];

        foreach ($cambios as $c) {
            $clave = "{$c['tabla']}.{$c['columna']}";
            $porColumna[$clave] = ($porColumna[$clave] ?? 0) + 1;
        }

        $this->info("Inquilino [{$tenantId}] — " . count($cambios) . ' registros por corregir:');

        foreach ($porColumna as $clave => $cuantos) {
            $this->line(sprintf('  %-42s %d', $clave, $cuantos));
        }

        $this->newLine();
        $this->line('Muestra:');

        foreach (array_slice($cambios, 0, 8) as $c) {
            $this->line("  - {$c['antes']}");
            $this->line("  + {$c['despues']}");
        }
    }

    /**
     * @param  list<array{tabla: string, columna: string, id: int, antes: string, despues: string}>  $cambios
     */
    private function guardarRespaldo(array $cambios, string $tenantId): string
    {
        $ruta = storage_path('app/reparacion-acentos');

        if (! is_dir($ruta)) {
            mkdir($ruta, 0755, true);
        }

        $archivo = "{$ruta}/{$tenantId}-" . date('Ymd-His') . '.json';

        file_put_contents(
            $archivo,
            json_encode($cambios, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );

        return $archivo;
    }

    /**
     * Escribe con condición sobre el valor anterior: si el registro cambió
     * entre la lectura y la escritura, se deja como está en vez de pisarlo.
     *
     * @param  list<array{tabla: string, columna: string, id: int, antes: string, despues: string}>  $cambios
     */
    private function escribir(array $cambios): int
    {
        return DB::transaction(function () use ($cambios): int {
            $escritos = 0;

            foreach ($cambios as $c) {
                $escritos += DB::table($c['tabla'])
                    ->where('id', $c['id'])
                    ->where($c['columna'], $c['antes'])
                    ->update([$c['columna'] => $c['despues']]);
            }

            return $escritos;
        });
    }
}
