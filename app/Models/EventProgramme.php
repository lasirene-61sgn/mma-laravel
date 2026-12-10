<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventProgramme extends Model
{
    use HasFactory;

    protected $fillable = [
        'admin_id',
        'name',
        'programme_date',
        'venue',
        'arrival_at',
        'departure_at',
        'schedule',
        'has_breakfast',
        'has_lunch',
        'has_dinner',
        'has_snacks',
        'food_notes',
        'jain_food_available',
        'pre_sunset_meal_available',
        'pre_sunset_notes',
        'transport_mode',
        'transport_details',
        'last_confirmation_date',
        'cancellation_policy',
        'coordinator_name',
        'coordinator_contact',
        'is_paid',
        'registration_fee',
        'fee_type',
        'payment_instructions',
        'payment_qr_image',
        'banner_image',
        'status',
    ];

    protected $casts = [
        'programme_date' => 'date',
        'arrival_at' => 'datetime',
        'departure_at' => 'datetime',
        'last_confirmation_date' => 'date',
        'has_breakfast' => 'boolean',
        'has_lunch' => 'boolean',
        'has_dinner' => 'boolean',
        'has_snacks' => 'boolean',
        'jain_food_available' => 'boolean',
        'pre_sunset_meal_available' => 'boolean',
        'is_paid' => 'boolean',
        'registration_fee' => 'decimal:2',
    ];

    protected $appends = [
        'banner_image_url',
        'payment_qr_image_url',
        'is_registration_open',
    ];

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    public function registrations()
    {
        return $this->hasMany(EventProgrammeRegistration::class, 'event_programme_id');
    }

    public function confirmedRegistrations()
    {
        return $this->hasMany(EventProgrammeRegistration::class, 'event_programme_id')
            ->where('status', 'confirmed');
    }

    /**
     * Members can register or modify until the end of last_confirmation_date.
     */
    public function getIsRegistrationOpenAttribute(): bool
    {
        if ($this->status !== 'active' || !$this->last_confirmation_date) {
            return false;
        }

        return Carbon::today()->lte($this->last_confirmation_date->copy()->startOfDay());
    }

    public function getBannerImageUrlAttribute(): ?string
    {
        return $this->banner_image ? asset('storage/' . $this->banner_image) : null;
    }

    public function getPaymentQrImageUrlAttribute(): ?string
    {
        return $this->payment_qr_image ? asset('storage/' . $this->payment_qr_image) : null;
    }

    /**
     * Human-readable list of included meals.
     */
    public function getIncludedMealsList(): array
    {
        $meals = [];
        if ($this->has_breakfast) {
            $meals[] = 'Breakfast';
        }
        if ($this->has_lunch) {
            $meals[] = 'Lunch';
        }
        if ($this->has_snacks) {
            $meals[] = 'Snacks';
        }
        if ($this->has_dinner) {
            $meals[] = 'Dinner';
        }

        return $meals;
    }

    /**
     * Human-readable transport arrangement label.
     */
    public function getTransportModeLabelAttribute(): string
    {
        return match ($this->transport_mode) {
            'mmlp' => 'Provided by MMLP',
            'self' => 'Self-arranged by Members',
            default => 'MMLP Provided or Self-arranged',
        };
    }

    /**
     * Calculate expected payment amount for a given member count.
     */
    public function calculateExpectedFee(int $totalMembers): float
    {
        if (!$this->is_paid) {
            return 0.0;
        }

        $fee = (float) ($this->registration_fee ?? 0);

        return $this->fee_type === 'per_person'
            ? round($fee * max(0, $totalMembers), 2)
            : round($fee, 2);
    }
}
