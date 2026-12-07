<?php

namespace App\Http\Controllers;

use App\Http\Requests\ParticipantRequest;
use App\Models\Company;
use App\Models\Participant;
use Illuminate\Http\Request;

class ParticipantController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q'));

        $participants = Participant::query()
            ->with('company')
            ->when($q, function ($query) use ($q) {
                $query->where('rut', 'like', "%{$q}%")
                    ->orWhere('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('position', 'like', "%{$q}%")
                    ->orWhereHas('company', function ($q2) use ($q) {
                        $q2->where('name', 'like', "%{$q}%");
                    });
            })
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        // OJO: no incluyas "Inicio" si tu breadcrumb ya lo agrega solo
        $breadcrumbs = [
            ['label' => 'Participantes', 'url' => route('participants.index')],
        ];

        return view('participants.index', compact('participants', 'q', 'breadcrumbs'));
    }

    public function create()
    {
        $companies = Company::orderBy('name')->get(['id', 'name']);

        $breadcrumbs = [
            ['label' => 'Participantes', 'url' => route('participants.index')],
            ['label' => 'Nuevo', 'url' => null],
        ];

        return view('participants.create', compact('companies', 'breadcrumbs'));
    }

    public function store(ParticipantRequest $request)
    {
        Participant::create($request->validated());

        return redirect()
            ->route('participants.index')
            ->with('success', 'Participante creado.');
    }

    public function edit(Participant $participant)
    {
        $companies = Company::orderBy('name')->get(['id', 'name']);

        $breadcrumbs = [
            ['label' => 'Participantes', 'url' => route('participants.index')],
            ['label' => 'Editar', 'url' => null],
        ];

        return view('participants.edit', compact('participant', 'companies', 'breadcrumbs'));
    }

    public function update(ParticipantRequest $request, Participant $participant)
    {
        $participant->update($request->validated());

        return redirect()
            ->route('participants.index')
            ->with('success', 'Participante actualizado.');
    }

    public function destroy(Participant $participant)
    {
        $participant->delete();

        return redirect()
            ->route('participants.index')
            ->with('success', 'Participante eliminado.');
    }

    // ✅ JSON para modal (igual patrón que relatores)
    public function json(Participant $participant)
    {
        $participant->load('company');

        return response()->json([
            'id' => $participant->id,
            'rut' => $participant->rut,
            'name' => $participant->first_name . ' ' . $participant->last_name,
            'email' => $participant->email,
            'phone' => $participant->phone,
            'position' => $participant->position,
            'status' => $participant->status,
            'company' => $participant->company?->name,
            'notes' => $participant->notes,
        ]);
    }
}
