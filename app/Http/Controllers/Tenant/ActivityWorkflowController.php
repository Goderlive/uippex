<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\AdministrativeUnit;
use App\Models\SubstantiveActivity;
use App\Models\MonthlyProgressReport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\RamtCertificate;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ActivityWorkflowController extends Controller
{
    /**
     * Gateway hierarchy check.
     */
    public function index()
    {
        $user = Auth::user();

        // Admin Roles: See all Departments
        if ($user->hasAnyRole(['Super-Admin', 'PMD-Planeación'])) {
            return Inertia::render('Activities/AdminDepartments', [
                'departments' => Department::all(),
            ]);
        }

        // Enlace-Dependencia Role: See only their areas
        if ($user->master_department_id) {
            $dept = clone $user->getCurrentDepartment();
            if (!$dept) return redirect()->route('dashboard')->with('error', 'Tu usuario no tiene una dependencia operativa para este año fiscal.');

            $areas = AdministrativeUnit::where('department_id', $dept->id)->get();
            
            // Phase 14.2: RAMT Multi-Área Departamental Math
            $ramtCompliance = [1 => false, 2 => false, 3 => false, 4 => false];
            $totalDepartmentActivities = SubstantiveActivity::whereIn('administrative_unit_id', $areas->pluck('id'))->count();
            $expectedQuarterTotal = $totalDepartmentActivities * 3;

            if ($expectedQuarterTotal > 0) {
                $quartersMap = [1 => [1, 2, 3], 2 => [4, 5, 6], 3 => [7, 8, 9], 4 => [10, 11, 12]];
                foreach ($quartersMap as $q => $monthsArr) {
                    $validatedCount = \App\Models\MonthlyProgressReport::whereHas('substantiveActivity', function($qBase) use ($areas) {
                        $qBase->whereIn('administrative_unit_id', $areas->pluck('id'));
                    })
                    ->whereIn('month', $monthsArr)
                    ->where('status', 1)
                    ->count();

                    $ramtCompliance[$q] = ($validatedCount === $expectedQuarterTotal);
                }
            }
            
            return Inertia::render('Activities/AreaList', [
                'areas' => $areas,
                'current_department_name' => $dept ? $dept->name : 'Área Asignada',
                'ramt_quarters_compliance' => $ramtCompliance,
                'is_enlace' => $user->hasRole('Enlace-Dependencia'),
            ]);
        }

        // Fallback for users without identity context
        return redirect()->route('dashboard')->with('error', 'Tu usuario no tiene una dependencia o rol operativo asignado.');
    }

    /**
     * Show areas for a specific department (Admin view or authorized Enlace).
     */
    public function showDepartment(Department $department)
    {
        $user = Auth::user();

        // Security: Prevent Enlaces from seeing other departments via URL tampering
        if (!$user->hasAnyRole(['Super-Admin', 'PMD-Planeación'])) {
            $userDept = $user->getCurrentDepartment();
            if (!$userDept || (int)$userDept->id !== (int)$department->id) {
                abort(403, 'Acceso denegado: No puedes consultar dependencias ajenas.');
            }
        }

        return Inertia::render('Activities/AreaList', [
            'areas' => $department->administrativeUnits,
            'current_department_name' => $department->name,
            'ramt_quarters_compliance' => null, // Admins don't generate RAMT
            'is_enlace' => false,
        ]);
    }

    /**
     * Core Work Interface: Show activities and capture monthly progress.
     */
    public function showArea(AdministrativeUnit $administrativeUnit, Request $request)
    {
        $user = Auth::user();

        // Security Check
        if (!$user->hasAnyRole(['Super-Admin', 'PMD-Planeación'])) {
            $userDept = $user->getCurrentDepartment();
            if (!$userDept || (int)$userDept->id !== (int)$administrativeUnit->department_id) {
                abort(403, 'Acceso denegado: Esta unidad no pertenece a tu dependencia.');
            }
        }

        // Month Selection Logic
        $month = (int) $request->input('month', date('n'));
        if ($month < 1 || $month > 12) $month = (int) date('n');

        $monthColMap = [
            1 => 'jan', 2 => 'feb', 3 => 'mar', 4 => 'apr', 5 => 'may', 6 => 'jun',
            7 => 'jul', 8 => 'aug', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec'
        ];
        $targetCol = $monthColMap[$month] . '_programmed';

        // Load activities with their annual schedule and the specific month's progress
        $activities = SubstantiveActivity::where('administrative_unit_id', $administrativeUnit->id)
            ->with(['monthlySchedule', 'progressReports' => function($q) use ($month) {
                $q->where('month', $month);
            }])
            ->get()
            ->map(function($activity) use ($targetCol, $month) {
                // Computed properties for the UI
                $activity->month_target = $activity->monthlySchedule ? (float)$activity->monthlySchedule->$targetCol : 0;
                $activity->current_report = $activity->progressReports->first();

                // La evidencia se sirve por una ruta con sesión, no como archivo
                // suelto: puede traer datos personales de quien recibió el apoyo.
                if ($activity->current_report && $activity->current_report->evidence_path) {
                    $activity->current_report->evidence_url = route('activities.evidence', $activity->current_report->id);
                }

                return $activity;
            });

        return Inertia::render('Activities/AreaActivitiesShow', [
            'unit' => $administrativeUnit,
            'activities' => $activities,
            'current_month' => $month,
            'can_validate' => $user->hasAnyRole(['Super-Admin', 'PMD-Planeación']),
        ]);
    }

    /**
     * Store or update monthly progress for an activity.
     */
    public function storeProgress(Request $request, SubstantiveActivity $activity)
    {
        $user = Auth::user();

        // Security
        if (!$user->hasAnyRole(['Super-Admin', 'PMD-Planeación'])) {
            $userDept = $user->getCurrentDepartment();
            if (!$userDept || (int)$userDept->id !== (int)$activity->administrativeUnit->department_id) {
                abort(403, 'No tienes permiso para reportar el avance de esta actividad.');
            }
        }

        $month = $request->month;

        // DIAMOND WALL RLS: If already validated, it's immutable for Enlace
        $existing = MonthlyProgressReport::where('substantive_activity_id', $activity->id)
            ->where('month', $month)
            ->first();

        if ($existing && $existing->status === 1) {
            abort(403, 'Este registro ya ha sido validado por Planeación Central y se encuentra cerrado.');
        }

        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'reported_value' => 'required|integer|min:0',
            'evidence' => 'nullable|image|mimes:jpg,jpeg,png|max:3048',
        ]);

        $evidencePath = null;

        // Reset status to 0 (En Revisión) on submission/update
        $data = [
            'reported_value' => $request->reported_value,
            'status' => 0, 
        ];

        // Disco 'local', no 'public': todo lo que cae en el disco público lo
        // sirve TenantAssetsController a quien conozca la ruta, sin sesión.
        if ($request->reported_value == 0 || $request->boolean('delete_evidence')) {
            if ($existing && $existing->evidence_path) {
                Storage::disk('local')->delete($existing->evidence_path);
            }
            $data['evidence_path'] = null;
        } else if ($request->hasFile('evidence')) {
            if ($existing && $existing->evidence_path) {
                Storage::disk('local')->delete($existing->evidence_path);
            }
            $data['evidence_path'] = $request->file('evidence')->store("evidencias/{$month}", 'local');
        }

        MonthlyProgressReport::updateOrCreate(
            [
                'substantive_activity_id' => $activity->id,
                'month' => $month,
            ],
            $data
        );

        return redirect()->back()->with('message', 'Avance reportado correctamente para validación.');
    }

    /**
     * Entrega el archivo de evidencia de un reporte.
     *
     * Existe para que la evidencia deje de vivir en el disco público, donde
     * `TenantAssetsController` la servía a cualquiera que conociera la ruta.
     * Aquí se exige sesión y se comprueba la dependencia: el enlace ve las de
     * la suya, Planeación ve todas.
     */
    public function showEvidence(MonthlyProgressReport $report)
    {
        $user = Auth::user();

        if (! $report->evidence_path) {
            abort(404, 'Este reporte no tiene archivo de evidencia.');
        }

        if (! $user->hasAnyRole(['Super-Admin', 'PMD-Planeación'])) {
            $userDept = $user->getCurrentDepartment();
            $reportDept = $report->substantiveActivity?->administrativeUnit?->department_id;

            if (! $userDept || (int) $userDept->id !== (int) $reportDept) {
                abort(403, 'Esta evidencia pertenece a otra dependencia.');
            }
        }

        if (! Storage::disk('local')->exists($report->evidence_path)) {
            abort(404, 'El archivo de evidencia ya no está en el almacenamiento.');
        }

        return Storage::disk('local')->response($report->evidence_path);
    }

    /**
     * Admin Audit: Validate or return a report with observations.
     */
    public function validateProgress(Request $request, MonthlyProgressReport $report)
    {
        $user = Auth::user();

        // RBAC Check
        if (!$user->hasAnyRole(['Super-Admin', 'PMD-Planeación'])) {
            abort(403, 'No tienes permisos de validación.');
        }

        $request->validate([
            'action' => 'required|string|in:approve,reject',
            'observations' => 'nullable|string|max:1000',
        ]);

        if ($request->action === 'approve') {
            $report->status = 1; // Validado
        } else {
            $report->status = 0; // Rechazado / Pendiente de nuevo
        }

        $report->validated_by = $user->id;
        $report->observations = $request->observations;
        $report->save();

        $msg = $request->action === 'approve' 
            ? "Registro de {$report->substantiveActivity->name} validado con éxito."
            : "Registro rechazado. Se han enviado las observaciones al enlace.";

        return redirect()->back()->with('message', $msg);
    }

    /**
     * Phase 14.2: PDF Download RAMT (Departamental)
     */
    public function downloadRamt(int $quarter)
    {
        $user = Auth::user();

        if (!$user->hasRole('Enlace-Dependencia')) {
            abort(403, 'Acceso denegado: Operación exclusiva para Enlaces de Dependencia.');
        }

        // Validate quarter limits
        if ($quarter < 1 || $quarter > 4) {
            abort(400, 'Cuartil inválido.');
        }

        $quartersMap = [1 => [1, 2, 3], 2 => [4, 5, 6], 3 => [7, 8, 9], 4 => [10, 11, 12]];
        $monthPrefixes = [
            1 => 'jan', 2 => 'feb', 3 => 'mar', 4 => 'apr', 5 => 'may', 6 => 'jun',
            7 => 'jul', 8 => 'aug', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec'
        ];
        $monthsArr = $quartersMap[$quarter];

        $userDept = clone $user->getCurrentDepartment();
        if (!$userDept) {
            abort(403, 'Usuario sin departamento activo asignado en este año fiscal.');
        }

        $department = Department::with([
            'holder',
            'administrativeUnits.substantiveActivities.monthlySchedule',
            'administrativeUnits.substantiveActivities.progressReports' => function($query) use ($monthsArr) {
                $query->whereIn('month', $monthsArr)->where('status', 1);
            }
        ])->find($userDept->id);
        
        if (!$department) {
            abort(403, 'Usuario sin departamento asignado.');
        }

        // Check if Department has activities mapped
        $areasIdArray = $department->administrativeUnits->pluck('id');
        $totalActivities = \App\Models\SubstantiveActivity::whereIn('administrative_unit_id', $areasIdArray)->count();
        if ($totalActivities === 0) {
            abort(403, 'No hay metas programadas para generar el RAMT departamental.');
        }

        // Strict Math Check: 100% of reports for this quarter must be validated
        $expectedQuarterTotal = $totalActivities * 3;
        $validatedCount = \App\Models\MonthlyProgressReport::whereHas('substantiveActivity', function($qBase) use ($areasIdArray) {
            $qBase->whereIn('administrative_unit_id', $areasIdArray);
        })
        ->whereIn('month', $monthsArr)
        ->where('status', 1)
        ->count();

        if ($validatedCount !== $expectedQuarterTotal) {
            abort(403, 'Aún no se ha completado y validado el 100% de los reportes correspondientes a este trimestre para toda la dependencia.');
        }

        // Generate or recycle the tracking certificate log
        $certificate = RamtCertificate::updateOrCreate(
            [
                'department_id' => $department->id,
                'quarter' => $quarter,
            ],
            [
                'issued_at' => now(),
            ]
        );

        $folio = $certificate->certificate_folio;
        $link_auditoria = url("/auditar/ramt/{$folio}");

        // Generate QR code base64 SVG string
        $qrCodeSvg = QrCode::size(120)->generate($link_auditoria);
        $qrCodeBase64 = base64_encode($qrCodeSvg);

        // Global accumulators
        $globalProg = 0;
        $globalRep = 0;

        foreach ($department->administrativeUnits as $area) {
            foreach ($area->substantiveActivities as $activity) {
                $actProg = 0;
                $actRep = 0;

                if ($activity->monthlySchedule) {
                    foreach ($monthsArr as $m) {
                        $col = $monthPrefixes[$m] . '_programmed';
                        $actProg += (float) $activity->monthlySchedule->$col;
                    }
                }

                foreach ($activity->progressReports as $report) {
                    $actRep += (float) $report->reported_value;
                }

                $globalProg += $actProg;
                $globalRep += $actRep;

                if ($actProg == 0) {
                    $actPercent = 100.00;
                } else {
                    $actPercent = ($actRep / $actProg) * 100;
                }

                $activity->setAttribute('trimestral_compliance_percent', number_format($actPercent, 2));
            }
        }

        if ($globalProg == 0) {
            $departmentGlobalPercentage = "100.00";
        } else {
            $departmentGlobalPercentage = number_format(($globalRep / $globalProg) * 100, 2);
        }

        $config = \App\Models\MunicipalConfiguration::getSettings();

        // Load PDF using the department relations directly
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.ramt_acuse', [
            'department' => $department,
            'user' => $user,
            'quarter' => $quarter,
            'config' => $config,
            'department_global_percentage' => $departmentGlobalPercentage,
            'certificate_folio' => $folio,
            'link_auditoria' => $link_auditoria,
            'qr_code_base64' => $qrCodeBase64,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("RAMT_Acuse_Tri{$quarter}_".$department->name.".pdf");
    }

    /**
     * Phase 17-A: Public Validation page for RAMT Certificate.
     */
    public function verifyRamt(string $folio)
    {
        $certificate = RamtCertificate::where('certificate_folio', $folio)->first();

        if (!$certificate) {
            abort(404, 'El folio de constancia RAMT especificado no existe o es inválido.');
        }

        $quarter = $certificate->quarter;
        $quartersMap = [1 => [1, 2, 3], 2 => [4, 5, 6], 3 => [7, 8, 9], 4 => [10, 11, 12]];
        $monthPrefixes = [
            1 => 'jan', 2 => 'feb', 3 => 'mar', 4 => 'apr', 5 => 'may', 6 => 'jun',
            7 => 'jul', 8 => 'aug', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec'
        ];
        $monthsArr = $quartersMap[$quarter];

        $department = Department::with([
            'holder',
            'administrativeUnits.substantiveActivities.monthlySchedule',
            'administrativeUnits.substantiveActivities.progressReports' => function($query) use ($monthsArr) {
                $query->whereIn('month', $monthsArr)->where('status', 1);
            }
        ])->find($certificate->department_id);

        if (!$department) {
            abort(404, 'La dependencia asociada a este certificado no existe.');
        }

        // Calculate progress percentages and attach public evidence URLs
        foreach ($department->administrativeUnits as $area) {
            foreach ($area->substantiveActivities as $activity) {
                $actProg = 0;
                $actRep = 0;

                if ($activity->monthlySchedule) {
                    foreach ($monthsArr as $m) {
                        $col = $monthPrefixes[$m] . '_programmed';
                        $actProg += (float) $activity->monthlySchedule->$col;
                    }
                }

                foreach ($activity->progressReports as $report) {
                    $actRep += (float) $report->reported_value;

                    // La constancia vuelve a mostrar el soporte documental: el
                    // auditor que trae el folio necesita ver la evidencia, no
                    // sólo que se le diga que existe.
                    //
                    // El archivo sigue en el disco privado. No se regresa al
                    // disco público, porque ahí lo sirve TenantAssetsController
                    // a quien adivine la ruta, sin folio y sin nada más. Se
                    // entrega por una ruta atada a este folio, que comprueba
                    // que el reporte pertenezca a esta dependencia y a este
                    // trimestre: se publica lo que la constancia ampara, no el
                    // acervo completo de la dependencia.
                    if ($report->evidence_path) {
                        $extension = mb_strtolower(pathinfo($report->evidence_path, PATHINFO_EXTENSION));

                        $report->setAttribute('evidence_kind', mb_strtoupper($extension));
                        $report->setAttribute('evidence_is_image', in_array(
                            $extension,
                            ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'bmp'],
                            true
                        ));
                        $report->setAttribute('evidence_url', route('activities.ramt.verify.evidence', [
                            'folio' => $certificate->certificate_folio,
                            'report' => $report->id,
                        ]));
                    }
                }

                if ($actProg == 0) {
                    $actPercent = 100.00;
                } else {
                    $actPercent = ($actRep / $actProg) * 100;
                }

                $activity->setAttribute('trimestral_compliance_percent', number_format($actPercent, 2));
            }
        }

        $config = \App\Models\MunicipalConfiguration::getSettings();
        $monthNames = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
            7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        return view('activities.verify_ramt', [
            'certificate' => $certificate,
            'department' => $department,
            'config' => $config,
            'monthsArr' => $monthsArr,
            'monthNames' => $monthNames,
        ]);
    }

    /**
     * Entrega la evidencia que ampara una constancia, para la página del folio.
     *
     * Es pública, como la constancia misma, pero no es el disco público: el
     * archivo vive en el disco privado y sólo sale por aquí, atado al folio que
     * lo ampara. Se comprueba que el reporte sea de la dependencia del
     * certificado, del trimestre del certificado y que esté validado. Así el
     * folio abre las evidencias de ese trimestre y nada más; sin folio no se
     * abre ninguna, y una ruta adivinada tampoco sirve porque ya no hay ruta
     * que sirva el archivo por sí sola.
     */
    public function verifyRamtEvidence(string $folio, MonthlyProgressReport $report)
    {
        $certificate = RamtCertificate::where('certificate_folio', $folio)->first();

        if (! $certificate) {
            abort(404, 'El folio de constancia RAMT especificado no existe o es inválido.');
        }

        if (! $report->evidence_path) {
            abort(404, 'Este reporte no tiene archivo de evidencia.');
        }

        // Sólo lo que la constancia ampara: mismo trimestre, misma dependencia
        // y validado. Un reporte de otra dependencia no se abre aunque el folio
        // sea legítimo.
        $quartersMap = [1 => [1, 2, 3], 2 => [4, 5, 6], 3 => [7, 8, 9], 4 => [10, 11, 12]];
        $monthsArr = $quartersMap[$certificate->quarter] ?? [];

        $reportDepartmentId = $report->substantiveActivity?->administrativeUnit?->department_id;

        $amparada = (int) $report->status === 1
            && in_array((int) $report->month, $monthsArr, true)
            && $reportDepartmentId !== null
            && (int) $reportDepartmentId === (int) $certificate->department_id;

        if (! $amparada) {
            abort(404, 'Esta evidencia no corresponde a la constancia consultada.');
        }

        if (! Storage::disk('local')->exists($report->evidence_path)) {
            abort(404, 'El archivo de evidencia ya no está en el almacenamiento.');
        }

        return Storage::disk('local')->response($report->evidence_path);
    }

    /**
     * Phase 16: Admin Paginated Schedule Manager.
     * Lists all activities with search + pagination for mass schedule editing.
     */
    public function adminManage(Request $request)
    {
        $search = $request->input('search');

        $activities = SubstantiveActivity::with(['administrativeUnit.department', 'monthlySchedule'])
            ->when($search, function ($query, string $search) {
                $query->where('name', 'ILIKE', "%{$search}%");
            })
            ->orderBy('administrative_unit_id')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Activities/AdminManage', [
            'activities' => $activities,
            'filters' => ['search' => $search],
        ]);
    }

    /**
     * Phase 16: Update a single ActivityMonthlySchedule (12-month matrix).
     */
    public function adminUpdateSchedule(Request $request, \App\Models\ActivityMonthlySchedule $schedule)
    {
        $validated = $request->validate([
            'jan_programmed' => 'required|integer|min:0',
            'feb_programmed' => 'required|integer|min:0',
            'mar_programmed' => 'required|integer|min:0',
            'apr_programmed' => 'required|integer|min:0',
            'may_programmed' => 'required|integer|min:0',
            'jun_programmed' => 'required|integer|min:0',
            'jul_programmed' => 'required|integer|min:0',
            'aug_programmed' => 'required|integer|min:0',
            'sep_programmed' => 'required|integer|min:0',
            'oct_programmed' => 'required|integer|min:0',
            'nov_programmed' => 'required|integer|min:0',
            'dec_programmed' => 'required|integer|min:0',
        ]);

        $schedule->update($validated);

        return redirect()->back()->with('message', 'Programación actualizada correctamente.');
    }
}
