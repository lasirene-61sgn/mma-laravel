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
        Schema::create('event_programme_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_programme_id')->constrained('event_programmes')->onDelete('cascade');
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');

            // Counts
            $table->unsignedInteger('adults_count')->default(1);
            $table->unsignedInteger('children_count')->default(0);
            $table->unsignedInteger('total_members')->default(1);

            // Food counts
            $table->unsignedInteger('jain_meals_count')->default(0);
            $table->unsignedInteger('regular_meals_count')->default(1);
            $table->unsignedInteger('pre_sunset_meals_count')->default(0);

            // Transport
            $table->enum('transport_preference', ['mmlp', 'self'])->default('self');
            $table->unsignedInteger('mmlp_transport_count')->default(0);
            $table->unsignedInteger('own_transport_count')->default(1);

            // Payment
            $table->enum('payment_status', ['not_required', 'pending', 'submitted', 'paid', 'rejected'])->default('not_required');
            $table->decimal('payment_amount', 10, 2)->nullable();
            $table->string('payment_screenshot')->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('payment_remark')->nullable();
            $table->timestamp('payment_verified_at')->nullable();

            // Registration status & audit
            $table->enum('status', ['confirmed', 'cancelled'])->default('confirmed');
            $table->text('notes')->nullable();
            $table->boolean('updated_by_admin')->default(false);
            $table->timestamps();

            $table->unique(['event_programme_id', 'customer_id'], 'epr_programme_customer_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_programme_registrations');
    }
};
