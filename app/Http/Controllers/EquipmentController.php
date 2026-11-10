<?php

namespace App\Http\Controllers;

use App\Http\Requests\EquipmentRequest;
use App\Models\Equipment;
use App\Services\EquipmentService;
use Illuminate\Http\Request;

/**
 * NCH 2728 — 7.6 Control de Equipos de Seguimiento y Medición.
 */
class EquipmentController extends Controller
{
    public function __construct(private EquipmentService $service)
    {
    }

    public function index(Request $request)
    {
        $calibration = $request->string('calibration')->toString();
        $search = $request->string('q')->toString();

        return view('quality.equipment.index', [
            'equipment' => Equipment::query()
                ->filter($calibration ?: null, $search ?: null)
                ->orderBy('code')
                ->paginate(20)
                ->withQueryString(),
            'calibration' => $calibration,
            'search' => $search,
        ]);
    }

    public function create()
    {
        return view('quality.equipment.form', [
            'equipment' => new Equipment(['status' => 'operational', 'requires_calibration' => true, 'calibration_frequency_months' => 12]),
        ]);
    }

    public function store(EquipmentRequest $request)
    {
        $equipment = $this->service->save(new Equipment(), $request->validated(), $request->file('certificate'));

        return redirect()->route('quality.equipment.index')->with('status', "Equipo {$equipment->code} registrado.");
    }

    public function edit(Equipment $equipment)
    {
        return view('quality.equipment.form', ['equipment' => $equipment]);
    }

    public function update(EquipmentRequest $request, Equipment $equipment)
    {
        $this->service->save($equipment, $request->validated(), $request->file('certificate'));

        return redirect()->route('quality.equipment.index')->with('status', "Equipo {$equipment->code} actualizado.");
    }

    public function destroy(Equipment $equipment)
    {
        $this->service->delete($equipment);

        return redirect()->route('quality.equipment.index')->with('status', 'Equipo eliminado.');
    }

    public function certificate(Equipment $equipment)
    {
        return $this->service->certificate($equipment);
    }
}
