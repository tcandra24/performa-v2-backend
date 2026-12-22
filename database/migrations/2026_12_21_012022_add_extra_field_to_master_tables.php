<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('master_positions', function (Blueprint $table) {
            $table->string('level', 100)->nullable()->after('name');
        });

        Schema::table('master_units', function (Blueprint $table) {
            $table->string('symbol', 20)->nullable()->after('name');
            // percent | unit_inverse | unit_direct | yes_no
            $table->string('type', 20)->default('unit_direct')->after('symbol');
        });

        Schema::table('master_employees', function (Blueprint $table) {
            $table->string('nik', 50)->nullable()->unique()->after('name');
            $table->string('email')->nullable()->unique()->after('nik');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('master_employees', function (Blueprint $table) {
            $table->dropUnique(['nik']);
            $table->dropUnique(['email']);
            $table->dropColumn(['nik', 'email']);
        });

        Schema::table('master_units', function (Blueprint $table) {
            $table->dropColumn(['symbol', 'type']);
        });

        Schema::table('master_positions', function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }
};
