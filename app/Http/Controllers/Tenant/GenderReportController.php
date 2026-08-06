<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\MunicipalConfiguration;
use App\Services\GenderCompositionReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Inertia\Inertia;
use Inertia\Response;

class GenderReportController extends Controller
{
    public function __construct(private readonly GenderCompositionReport $report)
    {
    }

    public function index(): Response
    {
        return Inertia::render('Reports/GenderComposition', [
            'report' => $this->report->build(),
        ]);
    }

    /**
     * Versión imprimible del reporte, para anexar como evidencia documental.
     */
    public function pdf()
    {
        $pdf = Pdf::loadView('pdf.gender_composition', [
            'report' => $this->report->build(),
            'config' => MunicipalConfiguration::getSettings(),
        ])->setPaper('letter', 'portrait');

        return $pdf->stream('Composicion_por_sexo_' . now()->format('Y-m-d') . '.pdf');
    }
}
