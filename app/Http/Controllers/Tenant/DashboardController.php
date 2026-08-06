<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\DashboardMetrics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardMetrics $metrics)
    {
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $isAdmin = $user->hasAnyRole(['Super-Admin', 'PMD-Planeación']);

        // Los enlaces sólo ven su propia dependencia; el ámbito no se toma de la
        // petición para que no se pueda ampliar manipulando la URL.
        $departmentId = $isAdmin ? null : $user->getCurrentDepartment()?->id;

        $month = $request->integer('month') ?: null;

        return Inertia::render('Dashboard', [
            'tenantId' => tenant('id'),
            'metrics' => $this->metrics->build($month, $departmentId),
            'scope' => [
                'is_admin' => $isAdmin,
                'department_name' => $isAdmin
                    ? null
                    : ($user->getCurrentDepartment()?->name ?? 'Sin dependencia asignada'),
            ],
        ]);
    }
}
