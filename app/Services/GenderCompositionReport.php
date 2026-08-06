<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Sex;
use App\Models\AdministrativeUnit;
use App\Models\Department;
use App\Models\OfficeHolder;
use App\Models\TrainingAttendee;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Composición por sexo del personal registrado en el sistema.
 *
 * Los porcentajes se calculan sobre la base declarada (personas con sexo
 * capturado), no sobre el total de registros: incluir a quienes aún no tienen
 * el dato capturado en el denominador subestimaría todas las categorías. La
 * cobertura de captura se reporta por separado para que el número sea auditable.
 */
class GenderCompositionReport
{
    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        return [
            'generated_at' => now()->toIso8601String(),
            'holders' => $this->holders(),
            'users' => $this->users(),
            'trainings' => $this->trainings(),
            'sex_labels' => $this->labels(),
        ];
    }

    /**
     * Titulares, separados por nivel jerárquico para hacer visible la brecha
     * entre mandos de dependencia y mandos de área.
     *
     * @return array<string, mixed>
     */
    private function holders(): array
    {
        $all = OfficeHolder::query()->get(['holdable_type', 'sex']);

        $byLevel = fn (string $type) => $this->breakdown(
            $all->where('holdable_type', $type)->pluck('sex')
        );

        $department = $byLevel(Department::class);
        $area = $byLevel(AdministrativeUnit::class);

        return [
            'department' => $department,
            'area' => $area,
            'total' => $this->breakdown($all->pluck('sex')),
            'leadership_gap' => $this->gap($department, $area),
        ];
    }

    /**
     * Personas usuarias del sistema, desglosadas por rol de seguridad.
     *
     * @return array<string, mixed>
     */
    private function users(): array
    {
        $users = User::query()->with('roles:id,name')->get(['id', 'sex']);

        $byRole = $users
            ->groupBy(fn (User $user) => $user->roles->first()->name ?? 'Sin rol asignado')
            ->map(fn (Collection $group) => $this->breakdown($group->pluck('sex')))
            ->sortKeys();

        return [
            'by_role' => $byRole,
            'total' => $this->breakdown($users->pluck('sex')),
        ];
    }

    /**
     * Acciones de capacitación y composición del padrón de asistentes.
     *
     * Se cuentan asistencias, no personas: quien asiste a dos sesiones cuenta
     * dos veces, que es como se reportan las acciones de capacitación.
     *
     * @return array<string, mixed>
     */
    private function trainings(): array
    {
        $attendees = TrainingAttendee::query()->get(['sex']);

        return [
            'sessions' => TrainingSession::query()->count(),
            'total_hours' => (float) TrainingSession::query()->sum('duration_hours'),
            'attendances' => $attendees->count(),
            'composition' => $this->breakdown($attendees->pluck('sex')),
        ];
    }

    /**
     * Desglose de una colección de valores de sexo.
     *
     * @param  Collection<int, Sex|null>  $values
     * @return array<string, mixed>
     */
    private function breakdown(Collection $values): array
    {
        $total = $values->count();

        $counts = [];
        foreach (Sex::cases() as $case) {
            $counts[$case->value] = $values->filter(fn (?Sex $sex) => $sex === $case)->count();
        }

        $uncaptured = $values->filter(fn (?Sex $sex) => $sex === null)->count();
        $declared = $total - $uncaptured;

        $percentages = [];
        foreach ($counts as $key => $count) {
            $percentages[$key] = $declared > 0 ? round($count * 100 / $declared, 1) : null;
        }

        return [
            'total' => $total,
            'declared' => $declared,
            'uncaptured' => $uncaptured,
            'coverage' => $total > 0 ? round($declared * 100 / $total, 1) : null,
            'counts' => $counts,
            'percentages' => $percentages,
        ];
    }

    /**
     * Diferencia en puntos porcentuales de participación de mujeres entre el
     * nivel de dependencia y el de área. Positiva significa mayor participación
     * en las titularidades de dependencia.
     *
     * @param  array<string, mixed>  $department
     * @param  array<string, mixed>  $area
     */
    private function gap(array $department, array $area): ?float
    {
        $top = $department['percentages'][Sex::Mujer->value] ?? null;
        $bottom = $area['percentages'][Sex::Mujer->value] ?? null;

        if ($top === null || $bottom === null) {
            return null;
        }

        return round($top - $bottom, 1);
    }

    /**
     * @return array<string, string>
     */
    private function labels(): array
    {
        $labels = [];
        foreach (Sex::cases() as $case) {
            $labels[$case->value] = $case->label();
        }

        return $labels;
    }
}
