<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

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
        'transport_options',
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
        'transport_options' => 'array',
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

    /**
     * Registration status label based on last_confirmation_date and programme_date:
     * - "Registration Open" while active and on or before last_confirmation_date (and programme_date not passed)
     * - "Event Has Ended" once last_confirmation_date or programme_date has passed
     */
    public function getRegistrationStageAttribute(): string
    {
        $today = Carbon::today();

        if ($this->programme_date && $today->gt($this->programme_date->copy()->startOfDay())) {
            return 'Event Has Ended';
        }

        if ($this->is_registration_open) {
            return 'Registration Open';
        }

        return 'Event Has Ended';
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
     * Structured transport options available for member selection in API/UI.
     *
     * @return array<int, array{key: string, label: string, details: string|null, mode: string}>
     */
    public function getTransportOptions(): array
    {
        $options = [];
        $hasCustomMmlp = false;
        $hasCustomSelf = false;
        $usedKeys = [];

        foreach ((array) ($this->transport_options ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $label = trim((string) ($item['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $mode = ($item['mode'] ?? 'mmlp') === 'self' ? 'self' : 'mmlp';
            if ($this->transport_mode === 'mmlp' && $mode !== 'mmlp') {
                continue;
            }
            if ($this->transport_mode === 'self' && $mode !== 'self') {
                continue;
            }

            $rawKey = trim((string) ($item['key'] ?? ''));
            $baseKey = $rawKey !== '' ? Str::slug($rawKey, '_') : Str::slug($label, '_');
            if ($baseKey === '') {
                $baseKey = 'option';
            }
            $key = $baseKey;
            $suffix = 2;
            while (in_array($key, $usedKeys, true)) {
                $key = $baseKey . '_' . $suffix++;
            }
            $usedKeys[] = $key;

            if ($mode === 'mmlp') {
                $hasCustomMmlp = true;
            } else {
                $hasCustomSelf = true;
            }

            $options[] = [
                'key' => $key,
                'label' => $label,
                'details' => isset($item['details']) && trim((string) $item['details']) !== ''
                    ? trim((string) $item['details'])
                    : null,
                'mode' => $mode,
            ];
        }

        if (in_array($this->transport_mode, ['mmlp', 'both'], true) && !$hasCustomMmlp) {
            $options[] = [
                'key' => 'mmlp',
                'label' => 'Provided by MMLP',
                'details' => $this->transport_details,
                'mode' => 'mmlp',
            ];
        }

        if (in_array($this->transport_mode, ['self', 'both'], true) && !$hasCustomSelf) {
            $options[] = [
                'key' => 'self',
                'label' => 'Self-arranged by Members',
                'details' => null,
                'mode' => 'self',
            ];
        }

        return $options;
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
