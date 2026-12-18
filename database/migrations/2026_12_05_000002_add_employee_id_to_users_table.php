<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('setting_users', function (Blueprint $table) {
            // Satu user terhubung ke paling banyak satu karyawan (dan sebaliknya)
            $table->foreignUuid('employee_id')
                ->nullable()
                ->after('id')
                ->unique()
                ->constrained('master_employees')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('setting_users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_id');
        });
    }
};
