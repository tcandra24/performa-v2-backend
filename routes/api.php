<?php

use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureEmployeeIsActive;

use App\Http\Controllers\Api\Setting\AuditLogController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Master\BranchController;
use App\Http\Controllers\Api\Master\CompanyController;
use App\Http\Controllers\Api\Master\DepartmentController;
use App\Http\Controllers\Api\Master\EmployeeController;
use App\Http\Controllers\Api\Master\EmployeePlacementController;
use App\Http\Controllers\Api\Master\OrgNodeController;
use App\Http\Controllers\Api\Master\PositionController;
use App\Http\Controllers\Api\Master\UnitController;
use App\Http\Controllers\Api\Setting\PermissionController;
use App\Http\Controllers\Api\Setting\RoleController;
use App\Http\Controllers\Api\Setting\UserController;
use App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator\AssessableEmployeeController;
use App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator\AssessmentController;
use App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator\AssessmentPdfController;
use App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator\AssessmentWorkflowController;
use App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator\AssessorGrantController;
use App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator\CompanySettingController;
use App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator\IndicatorApprovalSettingController;
use App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator\IndicatorController;
use App\Http\Controllers\Api\Transaction\KeyPerformanceIndicator\IndicatorDetailController;

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function(){
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', EnsureEmployeeIsActive::class, EnsurePasswordChanged::class])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Akun sendiri: cukup login, tanpa izin khusus
        Route::get('/setting/audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view');

        Route::get('/auth/profile', [AccountController::class, 'profile']);
        Route::put('/auth/password', [AccountController::class, 'updatePassword'])->middleware('throttle:5,1');
        Route::get('/auth/sessions', [AccountController::class, 'sessions']);
        Route::delete('/auth/sessions/others', [AccountController::class, 'destroyOtherSessions']);

        $simpleMasters = [
            'companies' => CompanyController::class,
            'branches' => BranchController::class,
            'departments' => DepartmentController::class,
            'positions' => PositionController::class,
            'units' => UnitController::class,
        ];

        // ---------------------------------------------------------------
        // Master & struktur organisasi
        // ---------------------------------------------------------------
        Route::prefix('master')->group(function () use ($simpleMasters) {
            // --- Baca
            Route::middleware('permission:master.view')->group(function () use ($simpleMasters) {
                foreach ($simpleMasters as $uri => $controller) {
                    Route::apiResource($uri, $controller)
                        ->only(['index', 'show'])
                        ->parameters([$uri => 'id']);
                }

                Route::apiResource('employees', EmployeeController::class)->only(['index', 'show']);
            });

            Route::middleware('permission:org.view')->group(function () {
                // "tree" harus didaftarkan sebelum org-nodes/{org_node}
                Route::get('org-nodes/tree', [OrgNodeController::class, 'tree']);
                Route::apiResource('org-nodes', OrgNodeController::class)->only(['index', 'show']);
                Route::get('companies/{company}/kpi-setting', [CompanySettingController::class, 'show']);
            });

            Route::get('employees/{employee}/placements', [EmployeePlacementController::class, 'index'])
                ->middleware('permission:master.view|org.view');

            // --- Tulis
            Route::middleware('permission:master.manage')->group(function () use ($simpleMasters) {
                foreach ($simpleMasters as $uri => $controller) {
                    Route::apiResource($uri, $controller)
                        ->only(['store', 'update', 'destroy'])
                        ->parameters([$uri => 'id']);
                }

                Route::apiResource('employees', EmployeeController::class)
                    ->only(['store', 'update', 'destroy']);
            });

            Route::middleware('permission:org.manage')->group(function () {
                Route::apiResource('org-nodes', OrgNodeController::class)
                    ->only(['store', 'update', 'destroy']);

                Route::post('employees/{employee}/placements', [EmployeePlacementController::class, 'store']);
                Route::patch('placements/{placement}', [EmployeePlacementController::class, 'update']);
                Route::delete('placements/{placement}', [EmployeePlacementController::class, 'destroy']);

                Route::put('companies/{company}/kpi-setting', [CompanySettingController::class, 'update']);
            });
        });

        // ---------------------------------------------------------------
        // KPI
        // ---------------------------------------------------------------
        Route::prefix('kpi')->group(function () {
            // --- Baca
            Route::middleware('permission:org.view')->group(function () {
                Route::apiResource('assessor-grants', AssessorGrantController::class)
                    ->only(['index', 'show']);
            });

            Route::middleware('permission:kpi.view')->group(function () {
                Route::apiResource('indicators', IndicatorController::class)->only(['index', 'show']);
                Route::get('indicators/{indicator}/validation', [IndicatorController::class, 'validation']);
                Route::get('approval-settings', [IndicatorApprovalSettingController::class, 'index']);
            });

            // Penilaian dibaca semua user yang login; hasilnya dibatasi di controller/policy
            // (pemegang kpi.view, penilai yang berwenang, atau approver pada penilaian itu)
            Route::get('assessments', [AssessmentController::class, 'index']);
            Route::get('assessments/{assessment}', [AssessmentController::class, 'show']);

            // PDF hanya untuk penilaian yang sudah disetujui; hak baca dicek di controller
            Route::get('assessments/{assessment}/pdf', AssessmentPdfController::class);

            // Persetujuan: wewenangnya ada pada baris approval (giliran level), dicek di service
            Route::get('approvals/pending', [AssessmentWorkflowController::class, 'pending']);
            Route::post('assessments/{assessment}/approve', [AssessmentWorkflowController::class, 'approve']);
            Route::post('assessments/{assessment}/reject', [AssessmentWorkflowController::class, 'reject']);

            // --- Penilai: lapisan 1 (izin kpi.assess); lapisan 2 (struktur organisasi) ada di service/policy
            Route::middleware('permission:kpi.assess')->group(function () {
                Route::get('assessable-employees', [AssessableEmployeeController::class, 'index']);
                Route::get('assessable-employees/{employee}', [AssessableEmployeeController::class, 'show']);

                Route::post('assessments', [AssessmentController::class, 'store']);
                Route::match(['put', 'patch'], 'assessments/{assessment}', [AssessmentController::class, 'update']);
                Route::delete('assessments/{assessment}', [AssessmentController::class, 'destroy']);
                Route::post('assessments/{assessment}/submit', [AssessmentWorkflowController::class, 'submit']);
            });

            // --- Tulis
            Route::middleware('permission:org.manage')->group(function () {
                Route::apiResource('assessor-grants', AssessorGrantController::class)
                    ->only(['store', 'update', 'destroy']);
            });

            Route::middleware('permission:kpi.manage')->group(function () {
                Route::apiResource('indicators', IndicatorController::class)
                    ->only(['store', 'update', 'destroy']);

                Route::post('indicators/{indicator}/activate', [IndicatorController::class, 'activate']);
                Route::post('indicators/{indicator}/deactivate', [IndicatorController::class, 'deactivate']);
                Route::post('indicators/{indicator}/new-version', [IndicatorController::class, 'newVersion']);

                Route::post('indicators/{indicator}/details', [IndicatorDetailController::class, 'store']);
                Route::match(['put', 'patch'], 'indicator-details/{detail}', [IndicatorDetailController::class, 'update']);
                Route::delete('indicator-details/{detail}', [IndicatorDetailController::class, 'destroy']);
                Route::put('indicator-details/{detail}/scores', [IndicatorDetailController::class, 'syncScores']);

                Route::put('approval-settings', [IndicatorApprovalSettingController::class, 'sync']);
            });
        });

        // ---------------------------------------------------------------
        // Setting
        // ---------------------------------------------------------------
        Route::prefix('setting')->group(function () {
            Route::middleware('permission:user.view')->group(function () {
                Route::apiResource('users', UserController::class)->only(['index']);
            });

            Route::middleware('permission:role.view')->group(function () {
                Route::apiResource('roles', RoleController::class)->only(['index']);
            });

            Route::middleware('permission:permission.view')->group(function () {
                Route::apiResource('permissions', PermissionController::class)->only(['index']);
            });

            Route::middleware('permission:user.manage')->group(function () {
                Route::apiResource('users', UserController::class)->only(['store', 'update', 'destroy']);
                Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->middleware('throttle:10,1');
            });

            Route::middleware('permission:role.manage')->group(function () {
                Route::apiResource('roles', RoleController::class)->only(['store', 'update', 'destroy']);
            });

            Route::middleware('permission:permission.manage')->group(function () {
                Route::apiResource('permissions', PermissionController::class)->only(['store', 'update', 'destroy']);
            });
        });
    });
});
