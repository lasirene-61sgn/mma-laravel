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
        Schema::create('event_programmes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('admins')->onDelete('cascade');
            $table->string('name');
            $table->date('programme_date');
            $table->string('venue');
            $table->dateTime('arrival_at')->nullable();
            $table->dateTime('departure_at')->nullable();
            $table->text('schedule')->nullable();

            // Food arrangements
            $table->boolean('has_breakfast')->default(false);
            $table->boolean('has_lunch')->default(false);
            $table->boolean('has_dinner')->default(false);
            $table->boolean('has_snacks')->default(false);
            $table->text('food_notes')->nullable();
            $table->boolean('jain_food_available')->default(false);
            $table->boolean('pre_sunset_meal_available')->default(false);
            $table->string('pre_sunset_notes')->nullable();

            // Transport arrangements
            $table->enum('transport_mode', ['mmlp', 'self', 'both'])->default('both');
            $table->text('transport_details')->nullable();

            // Deadlines, policies, coordinator
            $table->date('last_confirmation_date');
            $table->text('cancellation_policy')->nullable();
            $table->string('coordinator_name');
            $table->string('coordinator_contact', 50);

            // Payment configuration
            $table->boolean('is_paid')->default(false);
            $table->decimal('registration_fee', 10, 2)->nullable();
            $table->enum('fee_type', ['per_person', 'per_family'])->default('per_family');
            $table->text('payment_instructions')->nullable();
            $table->string('payment_qr_image')->nullable();

            // Optional poster/banner & status
            $table->string('banner_image')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_programmes');
    }
};
