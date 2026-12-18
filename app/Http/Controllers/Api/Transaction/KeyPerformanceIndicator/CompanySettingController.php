<?php

namespace App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator;

use App\Http\Controllers\Controller;
use App\Models\Master\Company;
use App\Models\Transaction\KeyPerformanceIndicator\CompanySetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Concerns\RespondsWithEnvelope;

class CompanySettingController extends Controller
{
   use RespondsWithEnvelope;

    public function show(Company $company): JsonResponse
    {
        return $this->payload($company, 'Pengaturan perusahaan berhasil diambil.');
    }

    public function update(Request $request, Company $company): JsonResponse
    {
        $data = $request->validate([
            'assessor_levels_up' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        CompanySetting::query()->updateOrCreate(['company_id' => $company->getKey()], $data);

        return $this->payload($company, 'Pengaturan perusahaan berhasil diperbarui.');
    }

    private function payload(Company $company, string $message): JsonResponse
    {
        return response()->json([
            ...$this->ok($message),
            'data' => [
                'company_id' => $company->getKey(),
                // Memakai default (2) jika company belum punya setting
                'assessor_levels_up' => CompanySetting::assessorLevelsUp($company->getKey()),
            ],
        ]);
    }
}
