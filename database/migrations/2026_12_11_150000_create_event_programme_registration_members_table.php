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
        Schema::dropIfExists('event_programme_registration_members');

        Schema::create('event_programme_registration_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_programme_registration_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('family_member_id')->nullable();
            $table->string('member_name');
            $table->string('relationship')->nullable();
            $table->enum('person_type', ['adult', 'child'])->default('adult');
            $table->boolean('breakfast')->default(false);
            $table->boolean('lunch')->default(false);
            $table->boolean('snacks')->default(false);
            $table->boolean('dinner')->default(false);
            $table->boolean('jain_food')->default(false);
            $table->boolean('pre_sunset_meal')->default(false);
            $table->enum('transport_preference', ['mmlp', 'self'])->default('self');
            $table->string('transport_option_key')->nullable();
            $table->timestamps();

            $table->foreign('event_programme_registration_id', 'eprm_reg_id_fk')
                ->references('id')
                ->on('event_programme_registrations')
                ->onDelete('cascade');
            $table->foreign('customer_id', 'eprm_cust_id_fk')
                ->references('id')
                ->on('customers')
                ->onDelete('cascade');
            $table->foreign('family_member_id', 'eprm_fm_id_fk')
                ->references('id')
                ->on('family_members')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_programme_registration_members');
    }
};
