<?php

namespace App\Services;

use App\Models\Equipment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * NCH 2728 — 7.6 Control de equipos: calcula la próxima calibración y guarda
 * el certificado en el disco privado.
 */
class EquipmentService
{
    private const DISK = 'local';

    public function save(Equipment $equipment, array $data, ?UploadedFile $certificate): Equipment
    {
        unset($data['certificate']);

        $equipment->fill($data);
        $equipment->next_calibration_at = $this->nextCalibration($data);

        if ($certificate) {
            if ($equipment->certificate_path) {
                Storage::disk(self::DISK)->delete($equipment->certificate_path);
            }

            $equipment->certificate_path = $certificate->storeAs(
                'equipment',
                Str::uuid() . '.' . strtolower($certificate->getClientOriginalExtension()),
                self::DISK
            );
            $equipment->certificate_name = $certificate->getClientOriginalName();
        }

        $equipment->save();

        return $equipment;
    }

    /**
     * Si se indica fecha, se respeta; si no, se calcula: última calibración + frecuencia.
     */
    private function nextCalibration(array $data): ?string
    {
        if (empty($data['requires_calibration'])) {
            return null;
        }

        if (! empty($data['next_calibration_at'])) {
            return $data['next_calibration_at'];
        }

        if (! empty($data['last_calibration_at']) && ! empty($data['calibration_frequency_months'])) {
            return now()->parse($data['last_calibration_at'])
                ->addMonthsNoOverflow((int) $data['calibration_frequency_months'])
                ->toDateString();
        }

        return null;
    }

    public function certificate(Equipment $equipment)
    {
        abort_unless($equipment->certificate_path && Storage::disk(self::DISK)->exists($equipment->certificate_path), 404);

        return Storage::disk(self::DISK)->download($equipment->certificate_path, $equipment->certificate_name);
    }

    public function delete(Equipment $equipment): void
    {
        if ($equipment->certificate_path) {
            Storage::disk(self::DISK)->delete($equipment->certificate_path);
        }

        $equipment->delete();
    }
}
