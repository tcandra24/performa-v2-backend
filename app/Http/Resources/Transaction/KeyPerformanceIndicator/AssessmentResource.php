<?php

namespace App\Http\Resources\Transaction\KeyPerformanceIndicator;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

use App\Http\Resources\Master\MasterResource;
use App\Enums\KeyPerformanceIndicator\Status;

class AssessmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'indicator_id' => $this->indicator_id,
            'month' => $this->month,
            'year' => $this->year,
            'total' => (float) $this->total,
            'note' => $this->note,
            'status' => $this->status->value,
            'revision' => $this->revision,
            'is_editable' => $this->isEditable(),
            'can_download_pdf' => $this->canDownloadPdf(),

            'employee' => $this->whenLoaded('employee', fn () => [
                'id' => $this->employee->id,
                'name' => $this->employee->name,
            ]),
            // Saat dimuat bersama details, frontend bisa membuat form isian dari sini
            'indicator' => new IndicatorResource($this->whenLoaded('indicator')),
            'company' => new MasterResource($this->whenLoaded('company')),
            'branch' => new MasterResource($this->whenLoaded('branch')),
            'department' => new MasterResource($this->whenLoaded('department')),
            'position' => new MasterResource($this->whenLoaded('position')),
            'assessed_by' => $this->whenLoaded('assessedBy', fn () => $this->assessedBy ? [
                'id' => $this->assessedBy->id,
                'name' => $this->assessedBy->name,
            ] : null),
            'updated_by' => $this->whenLoaded('updatedBy', fn () => $this->updatedBy ? [
                'id' => $this->updatedBy->id,
                'name' => $this->updatedBy->name,
            ] : null),

            'details_count' => $this->whenCounted('details'),
            'details' => AssessmentDetailResource::collection($this->whenLoaded('details')),

            // Riwayat approval semua revisi, urut revisi lalu level
            'approvals' => $this->whenLoaded('approvals', fn () => AssessmentApprovalResource::collection(
                $this->approvals->sortBy([['revision', 'asc'], ['level', 'asc']])->values()
            )),
            // Approver yang sedang ditunggu (null jika tidak sedang menunggu)
            'awaiting' => $this->whenLoaded('approvals', function () {
                $next = $this->awaitingApproval();

                return $next === null ? null : [
                    'level' => $next->level,
                    'user' => [
                        'id' => $next->user?->id,
                        'name' => $next->user?->name,
                    ],
                ];
            }),
            // Apakah user yang sedang login boleh approve/reject sekarang
            'can_approve' => $this->whenLoaded('approvals', function () use ($request) {
                $user = $request->user();
                $next = $this->awaitingApproval();

                return $user !== null
                    && $next !== null
                    && $next->user_id === $user->getKey()
                    && ($user->employee_id === null || $user->employee_id !== $this->employee_id);
            }),

            'submitted_at' => $this->submitted_at,
            'approved_at' => $this->approved_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /** Approval berikutnya pada revisi berjalan: level terendah yang masih waiting. */
    private function awaitingApproval(): mixed
    {
        if ($this->status !== Status::Waiting) {
            return null;
        }

        return $this->approvals
            ->filter(fn ($approval) => $approval->revision === $this->revision && $approval->status === Status::Waiting)
            ->sortBy('level')
            ->first();
    }
}
