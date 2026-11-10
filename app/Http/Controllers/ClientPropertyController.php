<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientPropertyRequest;
use App\Models\ClientProperty;
use App\Models\Company;
use App\Models\Execution;
use Illuminate\Http\Request;

/**
 * NCH 2728 — 7.5 Registro de Bienes de Propiedad del Cliente.
 */
class ClientPropertyController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        $search = $request->string('q')->toString();
        $companyId = $request->integer('company_id') ?: null;

        return view('quality.client-properties.index', [
            'properties' => ClientProperty::query()
                ->with(['company:id,name', 'execution:id,internal_code'])
                ->filter($status ?: null, $search ?: null, $companyId)
                ->latest('received_at')
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'companies' => Company::orderBy('name')->get(['id', 'name']),
            'status' => $status,
            'search' => $search,
            'companyId' => $companyId,
        ]);
    }

    public function create()
    {
        return $this->form(new ClientProperty(['received_at' => now(), 'status' => 'custody', 'category' => 'equipment']));
    }

    public function store(ClientPropertyRequest $request)
    {
        ClientProperty::create($request->validated());

        return redirect()->route('quality.client-properties.index')->with('status', 'Bien del cliente registrado.');
    }

    public function edit(ClientProperty $property)
    {
        return $this->form($property);
    }

    public function update(ClientPropertyRequest $request, ClientProperty $property)
    {
        $property->update($request->validated());

        return redirect()->route('quality.client-properties.index')->with('status', 'Registro actualizado.');
    }

    public function destroy(ClientProperty $property)
    {
        $property->delete();

        return redirect()->route('quality.client-properties.index')->with('status', 'Registro eliminado.');
    }

    private function form(ClientProperty $property)
    {
        return view('quality.client-properties.form', [
            'property' => $property,
            'companies' => Company::orderBy('name')->get(['id', 'name']),
            'executions' => Execution::latest('id')->get(['id', 'internal_code', 'course_name', 'company_id']),
        ]);
    }
}
