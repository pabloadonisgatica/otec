<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\ManagementReview;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * NCH 2728 — 5.6 / 8.0 Revisión por la Dirección.
 */
class ManagementReviewService
{
    public function __construct(private QualityIndicatorService $indicators)
    {
    }

    /**
     * Guarda el acta. Los indicadores del período se recalculan y quedan
     * congelados en el acta (no cambian si después cambian los datos).
     */
    public function save(ManagementReview $review, array $data): ManagementReview
    {
        return DB::transaction(function () use ($review, $data) {
            $from = Carbon::parse($data['period_from'])->startOfDay();
            $to = Carbon::parse($data['period_to'])->endOfDay();

            $review->fill([
                'review_date' => $data['review_date'],
                'period_from' => $data['period_from'],
                'period_to' => $data['period_to'],
                'attendees' => $data['attendees'],
                'inputs' => array_filter($data['inputs'] ?? [], fn ($value) => trim((string) $value) !== ''),
                'outputs' => array_filter($data['outputs'] ?? [], fn ($value) => trim((string) $value) !== ''),
                'actions' => array_values($data['actions'] ?? []),
                'indicators' => $this->indicators->build($from, $to)['groups'],
            ]);

            $review->code ??= $this->nextCode(Carbon::parse($data['review_date'])->year);
            $review->save();

            return $review;
        });
    }

    /** Datos para el PDF del acta. */
    public function pdfData(ManagementReview $review): array
    {
        $logo = AppSetting::get('app_logo');

        return [
            'review' => $review,
            'otec_name' => AppSetting::get('otec_name'),
            'logo_path' => $logo && Storage::disk('public')->exists($logo) ? Storage::disk('public')->path($logo) : null,
        ];
    }

    /** RD-2026-01, RD-2026-02… correlativo por año de la revisión. */
    private function nextCode(int $year): string
    {
        $prefix = "RD-{$year}-";

        $last = ManagementReview::where('code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->pluck('code')
            ->map(fn ($code) => (int) substr($code, strlen($prefix)))
            ->max() ?? 0;

        return $prefix . str_pad((string) ($last + 1), 2, '0', STR_PAD_LEFT);
    }
}
