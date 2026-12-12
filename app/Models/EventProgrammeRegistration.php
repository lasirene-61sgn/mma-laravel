<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventProgrammeRegistration extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_programme_id',
        'customer_id',
        'adults_count',
        'children_count',
        'total_members',
        'jain_meals_count',
        'regular_meals_count',
        'pre_sunset_meals_count',
        'breakfast_count',
        'lunch_count',
        'dinner_count',
        'snacks_count',
        'transport_preference',
        'mmlp_transport_count',
        'own_transport_count',
        'payment_status',
        'payment_amount',
        'payment_screenshot',
        'payment_reference',
        'payment_remark',
        'payment_verified_at',
        'status',
        'notes',
        'updated_by_admin',
    ];

    protected $casts = [
        'adults_count' => 'integer',
        'children_count' => 'integer',
        'total_members' => 'integer',
        'jain_meals_count' => 'integer',
        'regular_meals_count' => 'integer',
        'pre_sunset_meals_count' => 'integer',
        'breakfast_count' => 'integer',
        'lunch_count' => 'integer',
        'dinner_count' => 'integer',
        'snacks_count' => 'integer',
        'mmlp_transport_count' => 'integer',
        'own_transport_count' => 'integer',
        'payment_amount' => 'decimal:2',
        'payment_verified_at' => 'datetime',
        'updated_by_admin' => 'boolean',
    ];

    protected $appends = [
        'payment_screenshot_url',
    ];

    public function programme()
    {
        return $this->belongsTo(EventProgramme::class, 'event_programme_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function members()
    {
        return $this->hasMany(EventProgrammeRegistrationMember::class, 'event_programme_registration_id');
    }

    public function getPaymentScreenshotUrlAttribute(): ?string
    {
        return $this->payment_screenshot ? asset('storage/' . $this->payment_screenshot) : null;
    }

    public function isPendingPayment(): bool
    {
        return in_array($this->payment_status, ['pending', 'submitted', 'rejected'], true);
    }
}
