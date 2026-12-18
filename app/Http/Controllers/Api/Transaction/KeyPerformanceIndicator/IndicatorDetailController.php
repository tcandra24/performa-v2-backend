<?php

namespace App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\KeyPerformanceIndicator\IndicatorDetailRequest;
use App\Http\Requests\Transaction\KeyPerformanceIndicator\SyncScoresRequest;
use App\Http\Resources\Transaction\KeyPerformanceIndicator\IndicatorDetailResource;
use App\Models\Transaction\KeyPerformanceIndicator\Indicator;
use App\Models\Transaction\KeyPerformanceIndicator\IndicatorDetail;
use App\Services\Transaction\KeyPerformanceIndicator\IndicatorService;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;

class IndicatorDetailController extends Controller
{
    use RespondsWithEnvelope;

    public function __construct(private readonly IndicatorService $indicators)
    {
    }

    // public function show(IndicatorDetail $detail): IndicatorDetailResource
    // {
    //     return (new IndicatorDetailResource($detail->load(['unit', 'scores'])))
    //         ->additional($this->ok('Butir indikator berhasil diambil.'));
    // }

    public function store(IndicatorDetailRequest $request, Indicator $indicator): JsonResponse
    {
        $this->indicators->ensureEditable($indicator);
        $this->indicators->ensureWeightFits($indicator, (float) $request->validated('weight'));

        $detail = $indicator->details()->create($request->validated());

        return (new IndicatorDetailResource($detail->load(['unit', 'scores'])))
            ->additional($this->ok('Butir indikator berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(IndicatorDetailRequest $request, IndicatorDetail $detail): IndicatorDetailResource
    {
        $indicator = $detail->indicator;

        $this->indicators->ensureEditable($indicator);

        if ($request->has('weight')) {
            $this->indicators->ensureWeightFits($indicator, (float) $request->validated('weight'), $detail);
        }

        $detail->update($request->validated());

        return (new IndicatorDetailResource($detail->load(['unit', 'scores'])))
            ->additional($this->ok('Butir indikator berhasil diperbarui.'));
    }

    public function destroy(IndicatorDetail $detail): JsonResponse
    {
        // Butir yang sudah dipakai penilaian otomatis tertolak di sini (409),
        // karena indikatornya sudah terkunci atau punya penilaian.
        $this->indicators->ensureEditable($detail->indicator);

        $detail->delete();

        return response()->json($this->ok('Butir indikator berhasil dihapus.'));
    }

    /** Ganti seluruh tabel skor butir ini dalam satu permintaan. */
    public function syncScores(SyncScoresRequest $request, IndicatorDetail $detail): IndicatorDetailResource
    {
        $detail = $this->indicators->replaceScores($detail, $request->validated('scores'));

        return (new IndicatorDetailResource($detail->load('unit')))
            ->additional($this->ok('Aturan skor berhasil disimpan.'));
    }
}
