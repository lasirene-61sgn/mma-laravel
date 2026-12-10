<?php

namespace Tests\Unit;

use App\Models\EventProgramme;
use App\Services\EventProgrammeRegistrationService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EventProgrammeLogicTest extends TestCase
{
    public function test_prepare_payload_computes_meals_transport_and_per_person_fee(): void
    {
        $programme = new EventProgramme([
            'programme_date' => Carbon::today()->addDays(10),
            'last_confirmation_date' => Carbon::today()->addDays(5),
            'jain_food_available' => true,
            'pre_sunset_meal_available' => true,
            'transport_mode' => 'both',
            'is_paid' => true,
            'registration_fee' => 250.00,
            'fee_type' => 'per_person',
            'status' => 'active',
        ]);

        $service = new EventProgrammeRegistrationService();

        $payload = $service->preparePayload($programme, [
            'adults_count' => 2,
            'children_count' => 2,
            'jain_meals_count' => 1,
            'pre_sunset_meals_count' => 2,
            'transport_preference' => 'mmlp',
            'mmlp_transport_count' => 3,
        ]);

        $this->assertSame(4, $payload['total_members']);
        $this->assertSame(1, $payload['jain_meals_count']);
        $this->assertSame(3, $payload['regular_meals_count']);
        $this->assertSame(2, $payload['pre_sunset_meals_count']);
        $this->assertSame('mmlp', $payload['transport_preference']);
        $this->assertSame(3, $payload['mmlp_transport_count']);
        $this->assertSame(1, $payload['own_transport_count']);
        $this->assertSame(1000.0, $payload['payment_amount']);
        $this->assertSame('pending', $payload['payment_status']);
        $this->assertTrue($programme->is_registration_open);
    }

    public function test_prepare_payload_forces_self_transport_and_free_status(): void
    {
        $programme = new EventProgramme([
            'programme_date' => Carbon::today()->addDays(5),
            'last_confirmation_date' => Carbon::yesterday(),
            'jain_food_available' => false,
            'pre_sunset_meal_available' => false,
            'transport_mode' => 'self',
            'is_paid' => false,
            'status' => 'active',
        ]);

        $service = new EventProgrammeRegistrationService();

        $payload = $service->preparePayload($programme, [
            'adults_count' => 2,
            'children_count' => 1,
            'jain_meals_count' => 2,
            'pre_sunset_meals_count' => 1,
            'transport_preference' => 'mmlp',
            'mmlp_transport_count' => 2,
        ]);

        $this->assertSame(3, $payload['total_members']);
        $this->assertSame(0, $payload['jain_meals_count']);
        $this->assertSame(3, $payload['regular_meals_count']);
        $this->assertSame(0, $payload['pre_sunset_meals_count']);
        $this->assertSame('self', $payload['transport_preference']);
        $this->assertSame(0, $payload['mmlp_transport_count']);
        $this->assertSame(3, $payload['own_transport_count']);
        $this->assertSame(0.0, $payload['payment_amount']);
        $this->assertSame('not_required', $payload['payment_status']);
        $this->assertFalse($programme->is_registration_open);
    }

    public function test_prepare_payload_rejects_excessive_jain_meals(): void
    {
        $programme = new EventProgramme([
            'jain_food_available' => true,
            'transport_mode' => 'both',
            'status' => 'active',
        ]);

        $this->expectException(ValidationException::class);

        (new EventProgrammeRegistrationService())->preparePayload($programme, [
            'adults_count' => 1,
            'children_count' => 1,
            'jain_meals_count' => 3,
            'transport_preference' => 'self',
        ]);
    }

    public function test_prepare_payload_rejects_excessive_mmlp_transport_count(): void
    {
        $programme = new EventProgramme([
            'transport_mode' => 'mmlp',
            'status' => 'active',
        ]);

        $this->expectException(ValidationException::class);

        (new EventProgrammeRegistrationService())->preparePayload($programme, [
            'adults_count' => 2,
            'children_count' => 0,
            'transport_preference' => 'mmlp',
            'mmlp_transport_count' => 3,
        ]);
    }
}
