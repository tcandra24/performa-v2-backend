<?php

namespace App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\KeyPerformanceIndicator\SyncApprovalSettingRequest;
use App\Http\Resources\Transaction\KeyPerformanceIndicator\IndicatorApprovalResource;
use App\Models\Transaction\KeyPerformanceIndicator\IndicatorApproval;
use App\Services\Transaction\KeyPerformanceIndicator\IndicatorService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;

class IndicatorApprovalSettingController extends Controller
{
    use RespondsWithEnvelope;

    public function __construct(private readonly IndicatorService $indicators)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'company_id' => ['required', 'uuid'],
            'branch_id' => ['nullable', 'uuid'],
        ]);

        $rows = IndicatorApproval::query()
            ->with('user:id,name,email')
            ->where('company_id', $request->input('company_id'))
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->input('branch_id')))
            ->orderBy('branch_id')
            ->orderBy('level')
            ->get();

        return IndicatorApprovalResource::collection($rows)
            ->additional($this->ok('Daftar pengaturan approver berhasil diambil.'));
    }

    /** Mengganti seluruh pengaturan approver satu company + area. levels boleh kosong untuk menghapus. */
    public function sync(SyncApprovalSettingRequest $request): AnonymousResourceCollection
    {
        $rows = $this->indicators->syncApprovals(
            $request->validated('company_id'),
            $request->validated('branch_id'),
            $request->validated('levels'),
        );

        return IndicatorApprovalResource::collection($rows)
            ->additional($this->ok('Pengaturan approver berhasil disimpan.'));
    }
}
