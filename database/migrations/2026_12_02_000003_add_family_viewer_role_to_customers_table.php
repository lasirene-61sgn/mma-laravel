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
        Schema::table('customers', function (Blueprint $table) {
            $table->enum('role', ['primary', 'family_viewer'])->default('primary')->after('admin_id');
            $table->foreignId('parent_customer_id')->nullable()->after('role')->constrained('customers')->onDelete('cascade');
            $table->foreignId('family_member_id')->nullable()->after('parent_customer_id')->constrained('family_members')->onDelete('set null');
        });

        Schema::table('family_members', function (Blueprint $table) {
            $table->boolean('enable_viewer_login')->default(false)->after('mobile');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('family_members', function (Blueprint $table) {
            $table->dropColumn('enable_viewer_login');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('family_member_id');
            $table->dropConstrainedForeignId('parent_customer_id');
            $table->dropColumn('role');
        });
    }
};
