<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

use App\Policies\EmployeePolicy;
use App\Policies\AssessmentPolicy;

use App\Models\Master\Employee;
use App\Models\Transaction\KeyPerformanceIndicator\Assessment;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(Assessment::class, AssessmentPolicy::class);
    }
}
