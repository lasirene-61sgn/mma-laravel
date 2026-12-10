<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            if (!Schema::hasColumn('staff', 'admin_id')) {
                $table->foreignId('admin_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('admins')
                    ->onDelete('cascade');
            }

            if (!Schema::hasColumn('staff', 'module_permissions')) {
                $table->json('module_permissions')->nullable()->after('sidebar_permissions');
            }

            if (!Schema::hasColumn('staff', 'remember_token')) {
                $table->rememberToken()->after('password');
            }
        });

        // If a single admin exists, associate any pre-existing staff rows with that admin.
        if (Schema::hasTable('admins') && DB::table('admins')->count() === 1) {
            $onlyAdminId = DB::table('admins')->value('id');
            DB::table('staff')->whereNull('admin_id')->update(['admin_id' => $onlyAdminId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            if (Schema::hasColumn('staff', 'admin_id')) {
                $table->dropForeign(['admin_id']);
                $table->dropColumn('admin_id');
            }

            if (Schema::hasColumn('staff', 'module_permissions')) {
                $table->dropColumn('module_permissions');
            }

            if (Schema::hasColumn('staff', 'remember_token')) {
                $table->dropColumn('remember_token');
            }
        });
    }
};
