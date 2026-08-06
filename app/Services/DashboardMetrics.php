<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MonthlyProgressReport;
use App\Models\SubstantiveActivity;
use Illuminate\Support\Collection;

/**
 * Métricas de avance programático para el tablero ejecutivo.
 *
 * Dos decisiones que condicionan toda la aritmética:
 *
 * 1. Lo ejecutado sale de monthly_progress_reports con status validado. Las
 *    columnas *_executed de activity_monthly_schedules existen en el esquema
 *    pero ningún punto del código las escribe: están muertas y no deben usarse.
 *
 * 2. El cumplimiento NO se capa al 100%. Rebasar la meta es información real y
 *    el cap se retiró deliberadamente del sistema (commit 0a1d8c6).
 */
class DashboardMetrics
{
    private const MONTH_COLUMNS = [
        1 => 'jan', 2 => 'feb', 3 => 'mar', 4 => 'apr', 5 => 'may', 6 => 'jun',
        7 => 'jul', 8 => 'aug', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
    ];

    private const QUARTERS = [1 => [1, 2, 3], 2 => [4, 5, 6], 3 => [7, 8, 9], 4 => [10, 11, 12]];

    /** Estatus validado en monthly_progress_reports. */
    private const VALIDATED = 1;

    /**
     * @return array<string, mixed>
     */
    public function build(?int $throughMonth = null, ?int $departmentId = null): array
    {
        $throughMonth = $this->resolveThroughMonth($throughMonth);
        [$rows, $activityCount, $validated, $pending] = $this->load($throughMonth, $departmentId);

        return [
            'through_month' => $throughMonth,
            'month_name' => $this->monthName($throughMonth),
            'summary' => $this->summary($rows, $activityCount, $pending, $validated),
            'quarters' => $this->quarters($rows, $throughMonth),
            'departments' => $this->byDepartment($rows),
            'lagging' => $this->lagging($rows),
        ];
    }

    /**
     * El detalle de una sola dependencia, desglosado por área y actividad.
     * Lo usa la consulta pública, donde el ciudadano llega por dependencia y no
     * por el agregado del municipio.
     *
     * @return array<string, mixed>
     */
    public function detail(int $departmentId, ?int $throughMonth = null): array
    {
        $throughMonth = $this->resolveThroughMonth($throughMonth);
        [$rows, $activityCount, $validated, $pending] = $this->load($throughMonth, $departmentId);

        return [
            'through_month' => $throughMonth,
            'month_name' => $this->monthName($throughMonth),
            'summary' => $this->summary($rows, $activityCount, $pending, $validated),
            'quarters' => $this->quarters($rows, $throughMonth),
            'areas' => $this->byArea($rows),
        ];
    }

    /**
     * Carga las actividades del ámbito y les cruza los reportes validados.
     *
     * @return array{0: list<array<string, mixed>>, 1: int, 2: int, 3: int}
     */
    private function load(int $throughMonth, ?int $departmentId): array
    {
        $activities = SubstantiveActivity::query()
            ->with([
                'monthlySchedule',
                'administrativeUnit:id,name,department_id',
                'administrativeUnit.department:id,name',
            ])
            // Un enlace sólo ve su dependencia, igual que en el resto del sistema.
            ->when($departmentId, fn ($query) => $query->whereHas(
                'administrativeUnit',
                fn ($unit) => $unit->where('department_id', $departmentId)
            ))
            ->get();

        // Sólo los reportes validados cuentan como avance. Los pendientes se
        // reportan aparte porque son carga de trabajo, no cumplimiento.
        // Se acotan a las actividades ya cargadas para que el filtro por
        // dependencia también aplique a los conteos de reportes.
        $reports = MonthlyProgressReport::query()
            ->select(['substantive_activity_id', 'month', 'reported_value', 'status'])
            ->whereIn('substantive_activity_id', $activities->pluck('id'))
            ->get();

        $executedByActivityMonth = [];
        $pendingCount = 0;

        foreach ($reports as $report) {
            if ((int) $report->status === self::VALIDATED) {
                $key = $report->substantive_activity_id . ':' . $report->month;
                $executedByActivityMonth[$key] = (float) $report->reported_value;
            } else {
                $pendingCount++;
            }
        }

        return [
            $this->buildRows($activities, $executedByActivityMonth, $throughMonth),
            $activities->count(),
            count($executedByActivityMonth),
            $pendingCount,
        ];
    }

    /**
     * Una fila por actividad, con lo programado y lo ejecutado ya desglosado por
     * mes. Todo lo demás se agrega a partir de aquí.
     *
     * @param  Collection<int, SubstantiveActivity>  $activities
     * @param  array<string, float>  $executed
     * @return list<array<string, mixed>>
     */
    private function buildRows(Collection $activities, array $executed, int $throughMonth): array
    {
        $rows = [];

        foreach ($activities as $activity) {
            $schedule = $activity->monthlySchedule;

            $programmedByMonth = [];
            $executedByMonth = [];

            foreach (self::MONTH_COLUMNS as $month => $prefix) {
                $programmedByMonth[$month] = $schedule
                    ? (float) $schedule->{$prefix . '_programmed'}
                    : 0.0;
                $executedByMonth[$month] = $executed[$activity->id . ':' . $month] ?? 0.0;
            }

            $unit = $activity->administrativeUnit;

            $rows[] = [
                'activity_id' => $activity->id,
                'activity_name' => $activity->name,
                'measurement_unit' => $activity->measurement_unit,
                'unit_name' => $unit?->name ?? 'Sin área',
                'department_id' => $unit?->department?->id,
                'department_name' => $unit?->department?->name ?? 'Sin dependencia',
                'programmed_by_month' => $programmedByMonth,
                'executed_by_month' => $executedByMonth,
                'programmed_to_date' => $this->sumThrough($programmedByMonth, $throughMonth),
                'executed_to_date' => $this->sumThrough($executedByMonth, $throughMonth),
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function summary(array $rows, int $activityCount, int $pending, int $validated): array
    {
        $programmed = array_sum(array_column($rows, 'programmed_to_date'));
        $executed = array_sum(array_column($rows, 'executed_to_date'));

        // Las actividades sin meta anual no pueden incumplir: quedan fuera del
        // denominador de cobertura para no castigar a su dependencia.
        $withTarget = array_filter($rows, fn (array $row) => array_sum($row['programmed_by_month']) > 0);

        return [
            'activities_total' => $activityCount,
            'activities_with_target' => count($withTarget),
            'programmed_to_date' => round($programmed, 2),
            'executed_to_date' => round($executed, 2),
            'compliance' => $this->rate($executed, $programmed),
            'reports_validated' => $validated,
            'reports_pending' => $pending,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function quarters(array $rows, int $throughMonth): array
    {
        $out = [];

        foreach (self::QUARTERS as $quarter => $months) {
            $programmed = 0.0;
            $executed = 0.0;

            foreach ($rows as $row) {
                foreach ($months as $month) {
                    $programmed += $row['programmed_by_month'][$month];
                    $executed += $row['executed_by_month'][$month];
                }
            }

            // Un trimestre que todavía no cierra no puede "incumplir": mostrar 0%
            // en un periodo no vencido lo haría parecer rezago cuando su meta ni
            // siquiera es exigible aún.
            $isDue = end($months) <= $throughMonth;

            $out[] = [
                'quarter' => $quarter,
                'label' => 'T' . $quarter,
                'programmed' => round($programmed, 2),
                'executed' => round($executed, 2),
                'compliance' => $isDue ? $this->rate($executed, $programmed) : null,
                'is_due' => $isDue,
            ];
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function byDepartment(array $rows): array
    {
        $grouped = [];

        foreach ($rows as $row) {
            $key = $row['department_name'];

            $grouped[$key] ??= [
                'department_id' => $row['department_id'],
                'name' => $key,
                'activities' => 0,
                'programmed' => 0.0,
                'executed' => 0.0,
            ];

            $grouped[$key]['activities']++;
            $grouped[$key]['programmed'] += $row['programmed_to_date'];
            $grouped[$key]['executed'] += $row['executed_to_date'];
        }

        $out = [];

        foreach ($grouped as $entry) {
            $compliance = $this->rate($entry['executed'], $entry['programmed']);

            $out[] = [
                ...$entry,
                'programmed' => round($entry['programmed'], 2),
                'executed' => round($entry['executed'], 2),
                'compliance' => $compliance,
                'status' => $this->status($compliance),
            ];
        }

        // Las dependencias con menor cumplimiento primero: el tablero existe
        // para encontrar rezago, no para felicitar a quien va bien.
        usort($out, function (array $a, array $b) {
            if ($a['compliance'] === null) {
                return 1;
            }
            if ($b['compliance'] === null) {
                return -1;
            }

            return $a['compliance'] <=> $b['compliance'];
        });

        return $out;
    }

    /**
     * Las actividades de una dependencia, agrupadas por área.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function byArea(array $rows): array
    {
        $grouped = [];

        foreach ($rows as $row) {
            $key = $row['unit_name'];

            $grouped[$key] ??= [
                'name' => $key,
                'programmed' => 0.0,
                'executed' => 0.0,
                'activities' => [],
            ];

            $grouped[$key]['programmed'] += $row['programmed_to_date'];
            $grouped[$key]['executed'] += $row['executed_to_date'];

            $compliance = $this->rate($row['executed_to_date'], $row['programmed_to_date']);

            $grouped[$key]['activities'][] = [
                'id' => $row['activity_id'],
                'name' => $row['activity_name'],
                'measurement_unit' => $row['measurement_unit'],
                'programmed' => round($row['programmed_to_date'], 2),
                'executed' => round($row['executed_to_date'], 2),
                'compliance' => $compliance,
                'status' => $this->status($compliance),
            ];
        }

        $out = [];

        foreach ($grouped as $area) {
            $compliance = $this->rate($area['executed'], $area['programmed']);

            $out[] = [
                ...$area,
                'programmed' => round($area['programmed'], 2),
                'executed' => round($area['executed'], 2),
                'compliance' => $compliance,
                'status' => $this->status($compliance),
            ];
        }

        usort($out, fn (array $a, array $b) => strcmp($a['name'], $b['name']));

        return $out;
    }

    /**
     * Actividades con meta vencida y ejecución por debajo del 70%.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function lagging(array $rows): array
    {
        $lagging = [];

        foreach ($rows as $row) {
            if ($row['programmed_to_date'] <= 0) {
                continue;
            }

            $compliance = $this->rate($row['executed_to_date'], $row['programmed_to_date']);

            if ($compliance !== null && $compliance < 70.0) {
                $lagging[] = [
                    'activity_name' => $row['activity_name'],
                    'unit_name' => $row['unit_name'],
                    'department_name' => $row['department_name'],
                    'measurement_unit' => $row['measurement_unit'],
                    'programmed' => round($row['programmed_to_date'], 2),
                    'executed' => round($row['executed_to_date'], 2),
                    'compliance' => $compliance,
                ];
            }
        }

        usort($lagging, fn (array $a, array $b) => $a['compliance'] <=> $b['compliance']);

        return array_slice($lagging, 0, 15);
    }

    /**
     * @param  array<int, float>  $byMonth
     */
    private function sumThrough(array $byMonth, int $throughMonth): float
    {
        $total = 0.0;

        for ($month = 1; $month <= $throughMonth; $month++) {
            $total += $byMonth[$month];
        }

        return $total;
    }

    /**
     * Porcentaje sin cap: rebasar la meta es información, no un error.
     * Null cuando no hay nada programado — dividir daría infinito y mostrar 0%
     * acusaría de incumplimiento a quien no tenía meta.
     */
    private function rate(float $executed, float $programmed): ?float
    {
        if ($programmed <= 0) {
            return null;
        }

        return round($executed * 100 / $programmed, 1);
    }

    private function status(?float $compliance): string
    {
        return match (true) {
            $compliance === null => 'sin_meta',
            $compliance >= 120.0 => 'rebasada',
            $compliance >= 95.0 => 'optimo',
            $compliance >= 85.0 => 'aceptable',
            $compliance >= 70.0 => 'rezago',
            default => 'critico',
        };
    }

    private function resolveThroughMonth(?int $month): int
    {
        if ($month !== null) {
            return max(1, min(12, $month));
        }

        return (int) date('n');
    }

    private function monthName(int $month): string
    {
        return [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ][$month];
    }
}
