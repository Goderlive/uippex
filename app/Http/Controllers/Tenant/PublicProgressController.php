<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Services\DashboardMetrics;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Consulta pública del avance programático: la misma información que ve
 * Planeación, sin cuenta de usuario.
 *
 * Nada de datos internos. Los reportes pendientes de validar son carga de
 * trabajo de la UIPPE, no información del ejercicio, y se eliminan del
 * resumen antes de mandarlo al navegador.
 *
 * Sin caché a propósito: bajo multi-tenancy toda llamada al caché se etiqueta
 * por inquilino y el store `database` no soporta etiquetas, así que
 * Cache::remember revienta aquí. La protección del endpoint abierto es el
 * throttle declarado en la ruta.
 */
class PublicProgressController extends Controller
{
    public function __construct(private readonly DashboardMetrics $metrics)
    {
    }

    public function index(): Response
    {
        $metrics = $this->metrics->build();

        // El ranking de actividades más rezagadas se queda del lado interno.
        // La misma información está disponible entrando a cada dependencia,
        // pero publicarla ya ordenada de peor a mejor es una lista de exhibidos,
        // no un instrumento de consulta.
        unset($metrics['lagging']);

        return Inertia::render('Public/Progress', [
            'metrics' => [
                ...$metrics,
                'summary' => $this->publicSummary($metrics['summary']),
            ],
        ]);
    }

    public function show(Department $department): Response
    {
        $detail = $this->metrics->detail($department->id);

        return Inertia::render('Public/ProgressDepartment', [
            'department' => [
                'id' => $department->id,
                'name' => $department->name,
            ],
            'metrics' => [
                ...$detail,
                'summary' => $this->publicSummary($detail['summary']),
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    private function publicSummary(array $summary): array
    {
        unset($summary['reports_pending']);

        return $summary;
    }
}
