<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Master sederhana: id, name, is_active. */
    private array $simpleMasters = [
        'master_companies',
        'master_branches',
        'master_departments',
        'master_positions',
        'master_units',
    ];

    public function up(): void
    {
        foreach ($this->simpleMasters as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::create('master_employees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->foreignUuid('department_id')->constrained('master_departments')->restrictOnDelete();
            $table->foreignUuid('position_id')->constrained('master_positions')->restrictOnDelete();
            $table->foreignUuid('branch_id')->constrained('master_branches')->restrictOnDelete();
            $table->foreignUuid('company_id')->constrained('master_companies')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['company_id', 'branch_id', 'department_id', 'position_id'], 'employees_org_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_employees');

        foreach (array_reverse($this->simpleMasters) as $name) {
            Schema::dropIfExists($name);
        }
    }
};
