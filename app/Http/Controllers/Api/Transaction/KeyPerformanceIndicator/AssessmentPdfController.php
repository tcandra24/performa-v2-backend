<?php

namespace App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator;

use App\Http\Controllers\Controller;
use App\Models\Transaction\KeyPerformanceIndicator\Assessment;
use App\Services\Transaction\KeyPerformanceIndicator\AssessmentPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class AssessmentPdfController extends Controller
{
    public function __construct(private readonly AssessmentPdfService $pdf)
    {
    }

    /** Unduh PDF penilaian yang sudah disetujui. Tambahkan ?inline=1 untuk ditampilkan di browser. */
    public function __invoke(Request $request, Assessment $assessment): Response
    {
        // Hak baca dicek dulu agar status penilaian tidak bocor ke user yang tidak berhak
        Gate::authorize('view', $assessment);

        abort_unless(
            $assessment->canDownloadPdf(),
            409,
            'PDF hanya tersedia untuk penilaian yang sudah disetujui.'
        );

        $pdf = $this->pdf->render($assessment);
        $filename = $this->pdf->filename($assessment);

        return $request->boolean('inline') ? $pdf->stream($filename) : $pdf->download($filename);
    }
}
