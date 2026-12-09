<?php

namespace App\Services\ParticipantImport;

use App\Models\Execution;
use App\Models\Participant;
use App\Support\Rut;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Carga masiva de participantes en 3 pasos: subir → asignar columnas → revisar.
 * El archivo queda en el disco privado hasta confirmar; no se guarda nada
 * en la base de datos antes de la confirmación.
 *
 * Dos modos:
 * - Empresa: agrega a la empresa los participantes nuevos (los que ya existen
 *   en la empresa se omiten).
 * - Ejecución (la nómina de un curso): crea los nuevos, actualiza los que ya
 *   existen (solo con los datos que vienen llenos) e inscribe a todos en la
 *   ejecución. Los participantes de la empresa que no vienen en el archivo no
 *   se tocan.
 */
class ParticipantImportService
{
    private const DIRECTORY = 'imports/participants';

    /** Orden en la revisión: primero lo que necesita atención. */
    private const STATUS_ORDER = ['error' => 0, 'repeated' => 1, 'move' => 2, 'update' => 3, 'enrolled' => 4, 'existing' => 5, 'new' => 6];

    /** Estados que se guardan al confirmar. */
    public const SAVED_STATUSES = ['new', 'move', 'update', 'enrolled'];

    /** Datos del participante que se actualizan con lo que trae el archivo (si viene lleno). */
    private const UPDATABLE = ['first_name', 'last_name', 'email', 'phone', 'position'];

    public function __construct(private ImportFileReader $reader)
    {
    }

    public function store(UploadedFile $file): string
    {
        $this->pruneOldFiles();

        $extension = strtolower($file->getClientOriginalExtension() ?: 'csv');

        return $file->storeAs(self::DIRECTORY, Str::uuid() . '.' . $extension, 'local');
    }

    public function read(string $path): array
    {
        if (! Storage::disk('local')->exists($path)) {
            throw new ImportFileException('El archivo de la carga ya no está disponible.');
        }

        return $this->reader->read(Storage::disk('local')->path($path));
    }

    public function discard(string $path): void
    {
        Storage::disk('local')->delete($path);
    }

    public function suggestMapping(array $headers): array
    {
        return ParticipantImportFields::suggest($headers);
    }

    /**
     * Valida cada fila sin guardar nada.
     *
     * Reconoce a quien ya existe por RUT; sin RUT, por correo; sin ninguno,
     * por nombre y apellido dentro de la empresa. Si existe en otra empresa
     * queda como "move": al confirmar pasa a la empresa elegida.
     *
     * @param  string[]  $mapping  índice de columna => campo
     * @return array{rows: array, counts: array<string, int>}
     */
    public function review(string $path, array $mapping, int $companyId, ?Execution $execution = null): array
    {
        $file = $this->read($path);
        $index = $this->participantIndex($companyId);
        $enrolled = $execution
            ? $execution->participants()->pluck('participants.id')->flip()->all()
            : [];

        $seen = [];
        $rows = [];

        foreach ($file['rows'] as $row) {
            $item = $this->buildRow($row, $mapping);

            if ($item['errors'] === []) {
                [$key, $current, $label, $ambiguous] = $this->identify($item['data'], $index);

                if ($key !== null && isset($seen[$key])) {
                    $item['status'] = 'repeated';
                    $item['errors'][] = "{$label} repetido en el archivo (fila {$seen[$key]}).";
                } elseif ($ambiguous) {
                    $item['status'] = 'error';
                    $item['errors'][] = "Hay {$ambiguous} participantes con este nombre en la empresa: agrega RUT o correo para identificarlo.";
                } elseif ($current) {
                    $item['participant_id'] = $current->id;
                    $this->classifyExisting($item, $current, $companyId, $execution, $enrolled);
                }

                if ($key !== null) {
                    $seen[$key] ??= $row['line'];
                }

                if ($item['data']['rut'] === null && $item['status'] === 'new') {
                    $item['warnings'][] = $item['data']['email'] === null
                        ? 'Sin RUT ni correo: se reconoce por nombre en la empresa.'
                        : 'Sin RUT: queda pendiente para cursos SENCE y diplomas.';
                }
            }

            $rows[] = $item;
        }

        usort($rows, fn ($a, $b) => [self::STATUS_ORDER[$a['status']], $a['line']]
            <=> [self::STATUS_ORDER[$b['status']], $b['line']]);

        $counts = array_merge(
            array_fill_keys(array_keys(self::STATUS_ORDER), 0),
            array_count_values(array_column($rows, 'status'))
        );

        return ['rows' => $rows, 'counts' => $counts];
    }

    /**
     * Empresa: crea los nuevos y mueve a la empresa a los de otra (sin tocar sus datos).
     * Ejecución: además actualiza los datos de los que ya existen y los inscribe a todos.
     *
     * @return array{created: int, moved: int, updated: int, enrolled: int}
     */
    public function import(array $review, int $companyId, ?Execution $execution = null): array
    {
        $rows = collect($review['rows'])->whereIn('status', self::SAVED_STATUSES);

        return DB::transaction(function () use ($rows, $companyId, $execution) {
            $ids = [];
            $updated = 0;

            foreach ($rows as $row) {
                if ($row['status'] === 'new') {
                    $ids[] = Participant::create($row['data'] + [
                        'company_id' => $companyId,
                        'status' => 'activo',
                    ])->id;

                    continue;
                }

                $participant = Participant::find($row['participant_id']);

                if (! $participant) {
                    continue;
                }

                if ($row['status'] === 'move') {
                    $participant->company_id = $companyId;
                }

                if ($execution) {
                    $this->fillFromRow($participant, $row['data']);
                }

                if ($participant->isDirty()) {
                    $participant->save();
                    $updated += $row['status'] !== 'move' ? 1 : 0;
                }

                $ids[] = $participant->id;
            }

            $enrolled = $execution
                ? count($execution->participants()->syncWithoutDetaching($ids)['attached'])
                : 0;

            return [
                'created' => $rows->where('status', 'new')->count(),
                'moved' => $rows->where('status', 'move')->count(),
                'updated' => $updated,
                'enrolled' => $enrolled,
            ];
        });
    }

    /**
     * Participantes ya registrados, indexados para reconocerlos:
     * por RUT, por correo y por nombre completo dentro de la empresa.
     */
    private function participantIndex(int $companyId): array
    {
        $participants = Participant::query()
            ->with('company:id,name')
            ->get(['id', 'rut', 'email', 'first_name', 'last_name', 'company_id']);

        return [
            'rut' => $participants
                ->filter(fn ($participant) => Rut::clean($participant->rut) !== '')
                ->keyBy(fn ($participant) => Rut::clean($participant->rut)),
            'email' => $participants
                ->filter(fn ($participant) => filled($participant->email))
                ->keyBy(fn ($participant) => Str::lower($participant->email)),
            'name' => $participants
                ->where('company_id', $companyId)
                ->groupBy(fn ($participant) => $this->nameKey($participant->first_name, $participant->last_name)),
        ];
    }

    /**
     * Clave de la fila (para repetidos en el archivo) y participante que ya existe.
     * Con RUT: si nadie tiene ese RUT, puede ser alguien registrado sin RUT
     * (se busca por correo o nombre entre los que no tienen RUT).
     *
     * @return array{0: ?string, 1: ?Participant, 2: string, 3: int} clave, participante, etiqueta, coincidencias ambiguas
     */
    private function identify(array $data, array $index): array
    {
        $email = $data['email'];
        $nameKey = $this->nameKey($data['first_name'], $data['last_name']);

        if ($data['rut'] !== null) {
            $rut = Rut::clean($data['rut']);

            if (isset($index['rut'][$rut])) {
                return ['rut:' . $rut, $index['rut'][$rut], 'RUT', 0];
            }

            $withoutRut = fn ($participant) => $participant && Rut::clean($participant->rut) === '';
            $byEmail = $email !== null ? ($index['email'][$email] ?? null) : null;

            if ($withoutRut($byEmail)) {
                return ['rut:' . $rut, $byEmail, 'RUT', 0];
            }

            $byName = collect($index['name']->get($nameKey, []))->filter($withoutRut);

            return ['rut:' . $rut, $byName->count() === 1 ? $byName->first() : null, 'RUT', 0];
        }

        if ($email !== null) {
            return ['email:' . $email, $index['email'][$email] ?? null, 'Correo', 0];
        }

        $byName = collect($index['name']->get($nameKey, []));

        return [
            'name:' . $nameKey,
            $byName->count() === 1 ? $byName->first() : null,
            'Nombre',
            $byName->count() > 1 ? $byName->count() : 0,
        ];
    }

    /** Estado de una fila que corresponde a un participante ya registrado. */
    private function classifyExisting(array &$item, Participant $current, int $companyId, ?Execution $execution, array $enrolled): void
    {
        if ((int) $current->company_id !== $companyId) {
            $item['status'] = 'move';
            $item['warnings'][] = 'Ya existe en ' . ($current->company?->name ?? 'otra empresa')
                . ($execution ? ': pasará a esta empresa, se actualizan sus datos y se inscribe.' : ': pasará a esta empresa.');

            return;
        }

        if (! $execution) {
            $item['status'] = 'existing';
            $item['errors'][] = 'Ya está registrado en esta empresa.';

            return;
        }

        if (isset($enrolled[$current->id])) {
            $item['status'] = 'enrolled';
            $item['warnings'][] = 'Ya está en la ejecución: se actualizan sus datos.';

            return;
        }

        $item['status'] = 'update';
        $item['warnings'][] = 'Ya está registrado: se actualizan sus datos y se inscribe.';
    }

    /** Actualiza solo con los datos que vienen llenos; el RUT solo se completa si no tenía. */
    private function fillFromRow(Participant $participant, array $data): void
    {
        foreach (self::UPDATABLE as $field) {
            if (filled($data[$field] ?? null)) {
                $participant->{$field} = $data[$field];
            }
        }

        if (filled($data['rut']) && Rut::clean($participant->rut) === '') {
            $participant->rut = $data['rut'];
        }
    }

    private function nameKey(?string $firstName, ?string $lastName): string
    {
        return (string) Str::of($firstName . ' ' . $lastName)->ascii()->lower()->squish();
    }

    private function buildRow(array $row, array $mapping): array
    {
        $value = function (string $field) use ($row, $mapping): string {
            $parts = [];

            foreach ($mapping as $index => $target) {
                if ($target === $field && ($row['values'][$index] ?? '') !== '') {
                    $parts[] = $row['values'][$index];
                }
            }

            return Str::squish(implode(' ', $parts));
        };

        $errors = [];
        $warnings = [];

        // El RUT es opcional, pero si viene debe ser válido.
        $rawRut = $value('rut');
        $rut = Rut::isValid($rawRut) ? Rut::format($rawRut) : $rawRut;

        if ($rawRut !== '' && ! Rut::isValid($rawRut)) {
            $errors[] = 'RUT inválido (revisa el dígito verificador).';
        }

        $firstName = $value('first_name');
        $lastName = $value('last_name');

        if ($firstName === '') {
            $errors[] = 'Faltan los nombres.';
        }

        if ($lastName === '') {
            $errors[] = 'Faltan los apellidos.';
        }

        if (mb_strlen($firstName) > 255 || mb_strlen($lastName) > 255) {
            $errors[] = 'Nombre o apellido demasiado largo.';
        }

        $email = Str::lower($value('email'));

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $warnings[] = "Correo inválido ({$email}): se importará sin correo.";
            $email = '';
        }

        $phone = $value('phone');

        if (mb_strlen($phone) > 50) {
            $warnings[] = 'Teléfono demasiado largo: se importará sin teléfono.';
            $phone = '';
        }

        $position = $value('position');

        if (mb_strlen($position) > 150) {
            $warnings[] = 'Cargo demasiado largo: se importará sin cargo.';
            $position = '';
        }

        return [
            'line' => $row['line'],
            'status' => $errors === [] ? 'new' : 'error',
            'errors' => $errors,
            'warnings' => $warnings,
            'data' => [
                'rut' => $rut !== '' ? $rut : null,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email ?: null,
                'phone' => $phone ?: null,
                'position' => $position ?: null,
            ],
        ];
    }

    /** Borra archivos de cargas abandonadas (más de un día). */
    private function pruneOldFiles(): void
    {
        $disk = Storage::disk('local');
        $limit = now()->subDay()->getTimestamp();

        foreach ($disk->files(self::DIRECTORY) as $file) {
            if ($disk->lastModified($file) < $limit) {
                $disk->delete($file);
            }
        }
    }
}
