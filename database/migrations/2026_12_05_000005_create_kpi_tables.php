<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------------------------------------------------------------
        // Indikator
        // ---------------------------------------------------------------
        Schema::create('transaction_kpi_indicators', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->foreignUuid('department_id')->constrained('master_departments')->restrictOnDelete();
            $table->foreignUuid('position_id')->constrained('master_positions')->restrictOnDelete();
            $table->foreignUuid('branch_id')->constrained('master_branches')->restrictOnDelete();
            $table->foreignUuid('company_id')->constrained('master_companies')->restrictOnDelete();
            // Versi baru yang menggantikan indikator lama (indikator terkunci tidak boleh diedit)
            $table->foreignUuid('replaces_indicator_id')->nullable()
                ->constrained('transaction_kpi_indicators')->nullOnDelete();
            $table->boolean('is_lock')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(
                ['company_id', 'branch_id', 'department_id', 'position_id', 'is_active'],
                'kpi_indicators_scope_index'
            );
        });

        Schema::create('transaction_kpi_indicator_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('indicator_id')->constrained('transaction_kpi_indicators')->cascadeOnDelete();
            $table->foreignUuid('unit_id')->constrained('master_units')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->text('formula')->nullable();           // deskripsi rumus saja, tidak dieksekusi
            $table->decimal('target', 12, 3)->default(0);
            $table->decimal('weight', 6, 3)->default(0);   // bobot (%), total per indikator divalidasi = 100
            $table->string('rule', 20);                    // percent | boolean | general
            $table->string('direction', 20)->default('higher_better'); // higher_better | lower_better
            $table->string('score_basis', 20)->default('achievement'); // achievement | value
            $table->timestamps();
        });

        Schema::create('transaction_kpi_indicator_detail_scores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('indicator_detail_id')
                ->constrained('transaction_kpi_indicator_details', 'id', 'kpi_scores_detail_fk')
                ->cascadeOnDelete();
            $table->unsignedInteger('score_level');
            $table->string('operator', 10);                // = >= <= > < between
            $table->decimal('value_1', 12, 3);
            $table->decimal('value_2', 12, 3)->nullable(); // hanya untuk between (value_1 s/d value_2)
            $table->string('color', 20)->nullable();
            $table->timestamps();

            $table->unique(['indicator_detail_id', 'score_level'], 'kpi_scores_detail_level_unique');
        });

        DB::statement(
            "ALTER TABLE transaction_kpi_indicator_detail_scores
             ADD CONSTRAINT kpi_scores_between_range
             CHECK (operator <> 'between' OR (value_2 IS NOT NULL AND value_2 >= value_1))"
        );

        // Setting approver per company + branch (satu approver per level)
        Schema::create('transaction_kpi_indicator_approvals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('setting_users')->restrictOnDelete();
            $table->unsignedTinyInteger('level');          // 1..3
            $table->foreignUuid('branch_id')->constrained('master_branches')->restrictOnDelete();
            $table->foreignUuid('company_id')->constrained('master_companies')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'branch_id', 'level'], 'kpi_ind_appr_scope_level_unique');
        });

        DB::statement(
            'ALTER TABLE transaction_kpi_indicator_approvals
             ADD CONSTRAINT kpi_ind_appr_level_range CHECK (`level` BETWEEN 1 AND 3)'
        );

        // ---------------------------------------------------------------
        // Penilaian
        // ---------------------------------------------------------------
        Schema::create('transaction_kpi_assessment', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('indicator_id')->constrained('transaction_kpi_indicators')->restrictOnDelete();
            $table->foreignUuid('employee_id')->constrained('master_employees')->restrictOnDelete();

            // Snapshot penempatan karyawan saat penilaian dibuat (riwayat tidak bergeser saat mutasi)
            $table->foreignUuid('company_id')->constrained('master_companies')->restrictOnDelete();
            $table->foreignUuid('branch_id')->constrained('master_branches')->restrictOnDelete();
            $table->foreignUuid('department_id')->constrained('master_departments')->restrictOnDelete();
            $table->foreignUuid('position_id')->constrained('master_positions')->restrictOnDelete();

            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->decimal('total', 12, 3)->default(0);
            $table->text('note')->nullable();

            $table->string('status', 20)->default('draft'); // draft | waiting | approved | rejected
            $table->unsignedSmallInteger('revision')->default(1);
            $table->foreignUuid('assessed_by')->constrained('setting_users')->restrictOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('setting_users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            // Satu karyawan, satu penilaian per periode
            $table->unique(['employee_id', 'month', 'year'], 'kpi_assessment_employee_period_unique');
            $table->index(['year', 'month'], 'kpi_assessment_period_index');
            $table->index('status', 'kpi_assessment_status_index');
            $table->index(['company_id', 'branch_id'], 'kpi_assessment_scope_index');
        });

        DB::statement(
            'ALTER TABLE transaction_kpi_assessment
             ADD CONSTRAINT kpi_assessment_month_range CHECK (`month` BETWEEN 1 AND 12)'
        );

        Schema::create('transaction_kpi_assessment_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('assessment_id')->constrained('transaction_kpi_assessment')->cascadeOnDelete();
            $table->foreignUuid('indicator_detail_id')
                ->constrained('transaction_kpi_indicator_details', 'id', 'kpi_assess_details_detail_fk')
                ->restrictOnDelete();
            $table->decimal('value', 12, 3);

            // Snapshot aturan saat dinilai
            $table->decimal('target', 12, 3);
            $table->decimal('weight', 6, 3);
            $table->string('rule', 20);
            $table->string('direction', 20);
            $table->string('score_basis', 20);

            // Hasil perhitungan (dihitung di server)
            $table->decimal('achievement', 12, 3)->nullable();
            $table->unsignedInteger('score_level')->nullable();
            $table->string('score_color', 20)->nullable();
            $table->decimal('weighted_score', 12, 3)->default(0);
            $table->timestamps();

            $table->unique(['assessment_id', 'indicator_detail_id'], 'kpi_assess_details_unique');
        });

        Schema::create('transaction_kpi_assessment_approvals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('assessment_id')->constrained('transaction_kpi_assessment')->cascadeOnDelete();
            $table->unsignedSmallInteger('revision')->default(1);
            $table->unsignedTinyInteger('level');
            $table->foreignUuid('user_id')->constrained('setting_users')->restrictOnDelete();
            $table->string('status', 20)->default('waiting'); // waiting | approved | rejected
            $table->text('note')->nullable();
            $table->dateTime('acted_at')->nullable();
            $table->foreignUuid('branch_id')->constrained('master_branches')->restrictOnDelete();
            $table->foreignUuid('company_id')->constrained('master_companies')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['assessment_id', 'revision', 'level'], 'kpi_assess_appr_unique');
            $table->index(['user_id', 'status'], 'kpi_assess_appr_user_status_index');
        });

        DB::statement(
            'ALTER TABLE transaction_kpi_assessment_approvals
             ADD CONSTRAINT kpi_assess_appr_level_range CHECK (`level` BETWEEN 1 AND 3)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_kpi_assessment_approvals');
        Schema::dropIfExists('transaction_kpi_assessment_details');
        Schema::dropIfExists('transaction_kpi_assessment');
        Schema::dropIfExists('transaction_kpi_indicator_approvals');
        Schema::dropIfExists('transaction_kpi_indicator_detail_scores');
        Schema::dropIfExists('transaction_kpi_indicator_details');
        Schema::dropIfExists('transaction_kpi_indicators');
    }
};
