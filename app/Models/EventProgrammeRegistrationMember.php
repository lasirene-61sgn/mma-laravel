<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventProgrammeRegistrationMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_programme_registration_id',
        'customer_id',
        'family_member_id',
        'member_name',
        'relationship',
        'person_type',
        'breakfast',
        'lunch',
        'snacks',
        'dinner',
        'jain_food',
        'pre_sunset_meal',
        'transport_preference',
        'transport_option_key',
    ];

    protected $casts = [
        'breakfast' => 'boolean',
        'lunch' => 'boolean',
        'snacks' => 'boolean',
        'dinner' => 'boolean',
        'jain_food' => 'boolean',
        'pre_sunset_meal' => 'boolean',
    ];

    public function registration()
    {
        return $this->belongsTo(EventProgrammeRegistration::class, 'event_programme_registration_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function familyMember()
    {
        return $this->belongsTo(FamilyMember::class);
    }
}
