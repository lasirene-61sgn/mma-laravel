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
        Schema::table('event_programme_registrations', function (Blueprint $table) {
            if (!Schema::hasColumn('event_programme_registrations', 'breakfast_count')) {
                $table->unsignedInteger('breakfast_count')->default(0)->after('pre_sunset_meals_count');
            }
            if (!Schema::hasColumn('event_programme_registrations', 'lunch_count')) {
                $table->unsignedInteger('lunch_count')->default(0)->after('breakfast_count');
            }
            if (!Schema::hasColumn('event_programme_registrations', 'dinner_count')) {
                $table->unsignedInteger('dinner_count')->default(0)->after('lunch_count');
            }
            if (!Schema::hasColumn('event_programme_registrations', 'snacks_count')) {
                $table->unsignedInteger('snacks_count')->default(0)->after('dinner_count');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_programme_registrations', function (Blueprint $table) {
            foreach (['breakfast_count', 'lunch_count', 'dinner_count', 'snacks_count'] as $col) {
                if (Schema::hasColumn('event_programme_registrations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
