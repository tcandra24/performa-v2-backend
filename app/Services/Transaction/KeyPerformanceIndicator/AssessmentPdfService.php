<?php

namespace App\Services\Transaction\KeyPerformanceIndicator;

use App\Enums\KeyPerformanceIndicator\Rule as IndicatorRule;
use App\Enums\KeyPerformanceIndicator\Status;
use App\Models\Transaction\KeyPerformanceIndicator\Assessment;
use Barryvdh\DomPDF\Facade\Pdf as DomPdf;
use Barryvdh\DomPDF\PDF;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AssessmentPdfService
{
    public function __construct(private readonly PdfFormatter $format)
    {
    }

    /** Hanya penilaian berstatus approved yang boleh dicetak (dicek di controller). */
    public function render(Assessment $assessment): PDF
    {
        $pdf = DomPdf::loadView('pdf.kpi-assessment', $this->data($assessment));
        $pdf->setPaper('a4', 'portrait');

        return $pdf;
    }

    public function filename(Assessment $assessment): string
    {
        $name = Str::slug($assessment->employee->name) ?: 'karyawan';

        return sprintf('KPI-%s-%d-%02d.pdf', $name, $assessment->year, $assessment->month);
    }

    /** Data siap tampil untuk view PDF (semua sudah berupa teks yang diformat). */
    public function data(Assessment $assessment): array
    {
        $assessment->load([
            'employee',
            'company',
            'branch',
            'department',
            'position',
            'indicator',
            'assessedBy',
            'details.indicatorDetail.unit',
            'approvals.user',
        ]);

        $details = $assessment->details
            // UUID berurutan waktu: mengurutkan menurut id detail = urutan pembuatan di indikator
            ->sortBy('indicator_detail_id')
            ->values()
            ->map(function ($detail, int $index) {
                $boolean = $detail->rule === IndicatorRule::Boolean;
                $color = $this->format->safeColor($detail->score_color);

                return [
                    'no' => $index + 1,
                    'description' => $detail->indicatorDetail?->description ?: '-',
                    'unit' => $detail->indicatorDetail?->unit?->name ?? '-',
                    'target' => $boolean ? 'Ya' : $this->format->number($detail->target),
                    'weight' => $this->format->number($detail->weight),
                    'value' => $boolean
                        ? ((float) $detail->value >= 1 ? 'Ya' : 'Tidak')
                        : $this->format->number($detail->value),
                    'achievement' => $detail->achievement === null ? '-' : $this->format->number($detail->achievement),
                    'score_level' => $detail->score_level,
                    'score_color' => $color,
                    'score_text' => $color === null ? null : $this->format->contrastText($color),
                    'weighted_score' => $this->format->number($detail->weighted_score),
                ];
            })
            ->all();

        // Hanya jalur approval pada revisi yang berlaku
        $approvals = $assessment->approvals
            ->where('revision', $assessment->revision)
            ->sortBy('level')
            ->values()
            ->map(fn ($approval) => [
                'level' => $approval->level,
                'name' => $approval->user?->name ?? '-',
                'status' => $this->statusLabel($approval->status),
                'time' => $approval->acted_at ? $this->dateTime($approval->acted_at) : '-',
                'note' => $approval->note ?: '-',
            ])
            ->all();

        return [
            'id' => $assessment->getKey(),
            'company' => $assessment->company?->name ?? '-',
            'branch' => $assessment->branch?->name ?? '-',
            'department' => $assessment->department?->name ?? '-',
            'position' => $assessment->position?->name ?? '-',
            'employee' => $assessment->employee->name,
            'indicator' => $assessment->indicator->name,
            'period' => Carbon::create($assessment->year, $assessment->month, 1)->locale('id')->translatedFormat('F Y'),
            'revision' => $assessment->revision,
            'assessed_by' => $assessment->assessedBy?->name ?? '-',
            'status_label' => $this->statusLabel($assessment->status),
            'approved_at' => $assessment->approved_at ? $this->dateTime($assessment->approved_at) : null,
            'total' => $this->format->number($assessment->total),
            'note' => $assessment->note ?: null,
            'details' => $details,
            'approvals' => $approvals,
            'printed_at' => $this->dateTime(now()),
        ];
    }

    private function statusLabel(Status $status): string
    {
        return match ($status) {
            Status::Draft => 'Draft',
            Status::Waiting => 'Menunggu',
            Status::Approved => 'Disetujui',
            Status::Rejected => 'Ditolak',
        };
    }

    private function dateTime(CarbonInterface $value): string
    {
        return $value->copy()->locale('id')->translatedFormat('j F Y H:i');
    }
}
