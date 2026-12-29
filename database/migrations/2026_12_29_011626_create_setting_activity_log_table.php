<?php

use App\Models\Setting\Permission;
use App\Models\Setting\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('setting_activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable()->index();
            $table->text('description');
            // semua model memakai UUID
            $table->nullableUuidMorphs('subject', 'subject');
            $table->string('event')->nullable()->index();
            $table->nullableUuidMorphs('causer', 'causer');
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        // izin baru untuk database yang sudah berjalan, tanpa perlu seeding ulang
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::findOrCreate('audit.view', 'web');
        Role::query()->where('name', 'admin')->first()?->givePermissionTo($permission);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('setting_activity_log');
    }
};
