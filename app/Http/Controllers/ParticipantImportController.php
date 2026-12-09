<?php

namespace App\Http\Controllers;

use App\Http\Requests\MapParticipantImportColumnsRequest;
use App\Http\Requests\UploadParticipantImportRequest;
use App\Models\Company;
use App\Models\Execution;
use App\Services\ParticipantImport\ParticipantImportService as Imports;
use App\Services\ParticipantImport\ImportFileException;
use App\Services\ParticipantImport\ImportFileReader;
use App\Services\ParticipantImport\ParticipantImportFields;
use App\Services\ParticipantImport\ParticipantImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Carga masiva de participantes: subir → columnas → revisar → importar.
 * El estado de cada carga vive en sesión, identificado por un token.
 * Con execution_id es la nómina de una ejecución: además inscribe a todos.
 */
class ParticipantImportController extends Controller
{
    private const SESSION = 'participant_imports';

    public function __construct(private ParticipantImportService $imports)
    {
    }

    public function create(Request $request)
    {
        $execution = $request->filled('execution_id')
            ? Execution::with('company:id,name')->findOrFail($request->integer('execution_id'))
            : null;

        return view('participants.import', [
            'companies' => Company::orderBy('name')->get(['id', 'name']),
            'execution' => $execution,
            'breadcrumbs' => $this->breadcrumbs($execution),
            'maxRows' => ImportFileReader::MAX_ROWS,
        ]);
    }

    public function upload(UploadParticipantImportRequest $request): RedirectResponse
    {
        $path = $this->imports->store($request->file('file'));

        try {
            $file = $this->imports->read($path);
        } catch (ImportFileException $e) {
            $this->imports->discard($path);

            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        }

        $token = (string) Str::uuid();

        session()->put(self::SESSION . '.' . $token, [
            'path' => $path,
            'file_name' => $request->file('file')->getClientOriginalName(),
            'company_id' => (int) $request->input('company_id'),
            'execution_id' => $request->filled('execution_id') ? (int) $request->input('execution_id') : null,
            'mapping' => $this->imports->suggestMapping($file['headers']),
        ]);

        return redirect()->route('participants.import.columns', $token);
    }

    public function columns(string $token)
    {
        if (! $state = $this->state($token)) {
            return $this->expired();
        }

        try {
            $file = $this->imports->read($state['path']);
        } catch (ImportFileException) {
            return $this->expired();
        }

        return view('participants.import.columns', [
            'token' => $token,
            'state' => $state,
            'company' => Company::find($state['company_id']),
            'execution' => $this->execution($state),
            'headers' => $file['headers'],
            'samples' => array_column(array_slice($file['rows'], 0, 2), 'values'),
            'totalRows' => count($file['rows']),
            'mapping' => old('mapping', $state['mapping']),
            'fields' => ParticipantImportFields::FIELDS,
            'required' => ParticipantImportFields::REQUIRED,
            'breadcrumbs' => $this->breadcrumbs($this->execution($state)),
        ]);
    }

    public function saveColumns(MapParticipantImportColumnsRequest $request, string $token): RedirectResponse
    {
        if (! $this->state($token)) {
            return $this->expired();
        }

        session()->put(self::SESSION . '.' . $token . '.mapping', $request->mapping());

        return redirect()->route('participants.import.review', $token);
    }

    public function review(string $token)
    {
        if (! $state = $this->state($token)) {
            return $this->expired();
        }

        try {
            $review = $this->imports->review($state['path'], $state['mapping'], (int) $state['company_id'], $this->execution($state));
        } catch (ImportFileException) {
            return $this->expired();
        }

        return view('participants.import.review', [
            'token' => $token,
            'state' => $state,
            'company' => Company::find($state['company_id']),
            'execution' => $this->execution($state),
            'review' => $review,
            'breadcrumbs' => $this->breadcrumbs($this->execution($state)),
        ]);
    }

    public function confirm(string $token): RedirectResponse
    {
        if (! $state = $this->state($token)) {
            return $this->expired();
        }

        try {
            $review = $this->imports->review($state['path'], $state['mapping'], (int) $state['company_id'], $this->execution($state));
        } catch (ImportFileException) {
            return $this->expired();
        }

        $execution = $this->execution($state);
        $result = $this->imports->import($review, (int) $state['company_id'], $execution);

        $this->imports->discard($state['path']);
        session()->forget(self::SESSION . '.' . $token);

        $saved = collect($review['rows'])->whereIn('status', Imports::SAVED_STATUSES)->count();
        $skipped = count($review['rows']) - $saved;

        if ($execution) {
            $message = "Nómina cargada: {$result['enrolled']} " . ($result['enrolled'] === 1 ? 'participante inscrito' : 'participantes inscritos') . ' en la ejecución.'
                . ($result['created'] ? " {$result['created']} nuevos en la base de datos." : '')
                . ($result['updated'] ? " {$result['updated']} con datos actualizados." : '')
                . ($result['moved'] ? " {$result['moved']} pasaron a esta empresa." : '')
                . ($skipped ? " {$skipped} filas no se importaron." : '');

            return redirect()
                ->route('executions.show', [$execution, 'tab' => 'participants'])
                ->with('status', $message);
        }

        $message = "Se importaron {$result['created']} participantes."
            . ($result['moved'] ? " {$result['moved']} pasaron a esta empresa." : '')
            . ($skipped ? " {$skipped} filas no se importaron." : '');

        return redirect()
            ->route('participants.index')
            ->with('success', $message);
    }

    /** CSV con las filas que no se importarán y el motivo (abre bien en Excel). */
    public function errors(string $token)
    {
        if (! $state = $this->state($token)) {
            return $this->expired();
        }

        try {
            $review = $this->imports->review($state['path'], $state['mapping'], (int) $state['company_id'], $this->execution($state));
        } catch (ImportFileException) {
            return $this->expired();
        }

        $rows = array_filter($review['rows'], fn ($row) => ! in_array($row['status'], Imports::SAVED_STATUSES, true));

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Fila', 'RUT', 'Nombres', 'Apellidos', 'Correo', 'Teléfono', 'Cargo', 'Motivo'], ';', '"', '');

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['line'],
                    $row['data']['rut'],
                    $row['data']['first_name'],
                    $row['data']['last_name'],
                    $row['data']['email'],
                    $row['data']['phone'],
                    $row['data']['position'],
                    implode(' ', $row['errors']),
                ], ';', '"', '');
            }

            fclose($out);
        }, 'participantes-no-importados.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Plantilla opcional: cualquier Excel sirve, pero esta ya calza sola. */
    public function template()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Participantes');
        $sheet->fromArray([
            ['RUT', 'Nombres', 'Apellido paterno', 'Apellido materno', 'Correo', 'Teléfono', 'Cargo'],
            ['12.345.678-5', 'Juan Andrés', 'Pérez', 'González', 'juan.perez@empresa.cl', '+56 9 1234 5678', 'Supervisor'],
        ]);
        $sheet->getStyle('A1:G1')->getFont()->setBold(true);

        foreach (range('A', 'G') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            'plantilla-participantes.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function state(string $token): ?array
    {
        return session(self::SESSION . '.' . $token);
    }

    private function expired(): RedirectResponse
    {
        return redirect()
            ->route('participants.import.form')
            ->with('error', 'La carga expiró o ya fue procesada. Sube el archivo de nuevo.');
    }

    /** Ejecución de la carga (nómina de un curso), o null si es una carga a la empresa. */
    private function execution(array $state): ?Execution
    {
        return ! empty($state['execution_id']) ? Execution::find($state['execution_id']) : null;
    }

    private function breadcrumbs(?Execution $execution = null): array
    {
        if ($execution) {
            return [
                ['label' => 'Ejecuciones', 'url' => route('executions.index')],
                ['label' => $execution->internal_code ?: 'Ejecución', 'url' => route('executions.show', [$execution, 'tab' => 'participants'])],
                ['label' => 'Cargar nómina', 'url' => null],
            ];
        }

        return [
            ['label' => 'Participantes', 'url' => route('participants.index')],
            ['label' => 'Carga masiva', 'url' => null],
        ];
    }
}
