<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Node struktur: kombinasi company + branch + department + position, punya atasan (parent_id)
        Schema::create('master_org_nodes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('master_companies')->restrictOnDelete();
            $table->foreignUuid('branch_id')->constrained('master_branches')->restrictOnDelete();
            $table->foreignUuid('department_id')->constrained('master_departments')->restrictOnDelete();
            $table->foreignUuid('position_id')->constrained('master_positions')->restrictOnDelete();
            $table->unsignedTinyInteger('slot')->default(1);
            $table->foreignUuid('parent_id')->nullable()->constrained('master_org_nodes')->restrictOnDelete();
            $table->string('name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(
                ['company_id', 'branch_id', 'department_id', 'position_id', 'slot'],
                'org_nodes_unit_slot_unique'
            );
        });

        // Penempatan karyawan pada node (riwayat mutasi + rangkap jabatan)
        Schema::create('master_employee_placements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained('master_employees')->cascadeOnDelete();
            $table->foreignUuid('org_node_id')->constrained('master_org_nodes')->restrictOnDelete();
            $table->boolean('is_primary')->default(true);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            // 1 hanya untuk penempatan primer yang masih aktif (end_date kosong), selain itu NULL.
            // Kombinasi unique di bawah menjamin maksimal satu penempatan primer aktif per karyawan.
            $table->unsignedTinyInteger('active_primary')->nullable()
                ->virtualAs('CASE WHEN is_primary = 1 AND end_date IS NULL THEN 1 ELSE NULL END');
            $table->timestamps();

            $table->unique(['employee_id', 'active_primary'], 'placements_one_active_primary');
            $table->index(['employee_id', 'end_date'], 'placements_employee_end_index');
            $table->index(['org_node_id', 'end_date'], 'placements_node_end_index');
        });

        // Berapa level di atas yang boleh ikut menilai, per company
        Schema::create('kpi_company_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->unique()->constrained('master_companies')->cascadeOnDelete();
            $table->unsignedTinyInteger('assessor_levels_up')->default(2);
            $table->timestamps();
        });

        // Izin menilai di luar hierarki (HR, garis putus-putus, dsb.)
        Schema::create('kpi_assessor_grants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Tepat salah satu terisi (divalidasi di model AssessorGrant)
            $table->foreignUuid('assessor_employee_id')->nullable()->constrained('master_employees')->cascadeOnDelete();
            $table->foreignUuid('assessor_node_id')->nullable()->constrained('master_org_nodes')->cascadeOnDelete();
            // Cakupan karyawan yang boleh dinilai; null = semua
            $table->foreignUuid('company_id')->constrained('master_companies')->cascadeOnDelete();
            $table->foreignUuid('branch_id')->nullable()->constrained('master_branches')->cascadeOnDelete();
            $table->foreignUuid('department_id')->nullable()->constrained('master_departments')->cascadeOnDelete();
            $table->foreignUuid('position_id')->nullable()->constrained('master_positions')->cascadeOnDelete();
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('note')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('setting_users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'is_active'], 'grants_company_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_assessor_grants');
        Schema::dropIfExists('kpi_company_settings');
        Schema::dropIfExists('master_employee_placements');
        Schema::dropIfExists('master_org_nodes');
    }
};
