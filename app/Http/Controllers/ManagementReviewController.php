<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManagementReviewRequest;
use App\Models\ManagementReview;
use App\Services\ManagementReviewService;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * NCH 2728 — 5.6 / 8.0 Revisión por la Dirección.
 */
class ManagementReviewController extends Controller
{
    public function __construct(private ManagementReviewService $service)
    {
    }

    public function index()
    {
        return view('quality.management-reviews.index', [
            'reviews' => ManagementReview::latest('review_date')->latest('id')->paginate(20),
        ]);
    }

    public function create()
    {
        $last = ManagementReview::latest('period_to')->first();

        return view('quality.management-reviews.form', [
            'review' => new ManagementReview([
                'review_date' => now(),
                'period_from' => $last ? $last->period_to->copy()->addDay() : now()->startOfYear(),
                'period_to' => now(),
                'actions' => [],
            ]),
            'previous' => $last,
        ]);
    }

    public function store(ManagementReviewRequest $request)
    {
        $review = $this->service->save(new ManagementReview(), $request->validated());

        return redirect()->route('quality.management-reviews.show', $review)->with('status', "Acta {$review->code} guardada.");
    }

    public function show(ManagementReview $review)
    {
        return view('quality.management-reviews.show', ['review' => $review]);
    }

    public function edit(ManagementReview $review)
    {
        return view('quality.management-reviews.form', ['review' => $review, 'previous' => null]);
    }

    public function update(ManagementReviewRequest $request, ManagementReview $review)
    {
        $this->service->save($review, $request->validated());

        return redirect()->route('quality.management-reviews.show', $review)->with('status', 'Acta actualizada.');
    }

    public function destroy(ManagementReview $review)
    {
        $review->delete();

        return redirect()->route('quality.management-reviews.index')->with('status', 'Acta eliminada.');
    }

    public function pdf(ManagementReview $review)
    {
        return Pdf::loadView('quality.management-reviews.pdf', $this->service->pdfData($review))
            ->setPaper('letter', 'portrait')
            ->stream('revision-direccion-' . $review->code . '.pdf');
    }
}
