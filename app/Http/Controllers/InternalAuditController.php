<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuditFindingRequest;
use App\Http\Requests\InternalAuditRequest;
use App\Models\AuditFinding;
use App\Models\InternalAudit;
use App\Services\InternalAuditService;
use Illuminate\Http\Request;

/**
 * NCH 2728 — 8.0 Programa de Auditoría (por año) y hallazgos de cada auditoría.
 */
class InternalAuditController extends Controller
{
    public function __construct(private InternalAuditService $service)
    {
    }

    public function index(Request $request)
    {
        $years = InternalAudit::selectRaw('YEAR(planned_date) AS year')->distinct()->pluck('year')
            ->push((int) now()->year)->unique()->sortDesc()->values();
        $year = $request->integer('year') ?: (int) now()->year;

        $audits = InternalAudit::whereYear('planned_date', $year)
            ->withCount([
                'findings',
                'findings as nc_count' => fn ($q) => $q->where('type', 'nc'),
            ])
            ->orderBy('planned_date')
            ->get();

        return view('quality.audits.index', [
            'audits' => $audits,
            'year' => $year,
            'years' => $years,
            'done' => $audits->where('status', 'done')->count(),
            'planned' => $audits->where('status', '!=', 'cancelled')->count(),
        ]);
    }

    public function create()
    {
        return view('quality.audits.form', ['audit' => new InternalAudit(['status' => 'planned', 'planned_date' => now()->addMonth()])]);
    }

    public function store(InternalAuditRequest $request)
    {
        $audit = $this->service->save(new InternalAudit(), $request->validated(), $request->file('report'));

        return redirect()->route('quality.audits.show', $audit)->with('status', "Auditoría {$audit->code} programada.");
    }

    public function show(InternalAudit $audit)
    {
        $audit->load('findings.nonConformity:id,code,status');

        return view('quality.audits.show', ['audit' => $audit]);
    }

    public function edit(InternalAudit $audit)
    {
        return view('quality.audits.form', ['audit' => $audit]);
    }

    public function update(InternalAuditRequest $request, InternalAudit $audit)
    {
        $this->service->save($audit, $request->validated(), $request->file('report'));

        return redirect()->route('quality.audits.show', $audit)->with('status', 'Auditoría actualizada.');
    }

    public function destroy(InternalAudit $audit)
    {
        $year = $audit->planned_date->year;
        $this->service->delete($audit);

        return redirect()->route('quality.audits.index', ['year' => $year])->with('status', 'Auditoría eliminada.');
    }

    public function report(InternalAudit $audit)
    {
        return $this->service->report($audit);
    }

    public function storeFinding(AuditFindingRequest $request, InternalAudit $audit)
    {
        $this->service->addFinding($audit, $request->validated());

        return redirect()->to(route('quality.audits.show', $audit) . '#hallazgos')->with('status', 'Hallazgo registrado.');
    }

    public function destroyFinding(InternalAudit $audit, AuditFinding $finding)
    {
        $finding->delete();

        return redirect()->to(route('quality.audits.show', $audit) . '#hallazgos')->with('status', 'Hallazgo eliminado.');
    }
}
