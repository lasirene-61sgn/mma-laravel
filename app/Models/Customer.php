<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Village;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\DB;

class Customer extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'admin_id',
        'role',
        'parent_customer_id',
        'family_member_id',
        'village_id',
        'area',
        'name',
        'image',
        'background_image',
        'father_name',
        'gotra',
        'label_name',
        'district',
        'ms_firm_name',
        'dno',
        'street_road',
        'address2',
        'city',
        'pincode',
        'mobile',
        'whatsapp',
        'email',
        'age',
        'gender',
        'business_type',
        'business_name',
        'product_service',
        'office_address',
        'date_of_birth',
        'anniversary_date',
        'education',
        'occupation',
        'blood_group',
        'hobbies',
        'native_place',
        'status',
        'password',
        'otp',
        'otp_expires_at',
        'is_password_set',
        'admin_customer_id',
        'fcm_token',
    ];

    protected $hidden = [
        'password',
        'otp',
    ];

    protected $casts = [
        'otp_expires_at' => 'datetime',
        'is_password_set' => 'boolean',
        'date_of_birth' => 'date',
        'anniversary_date' => 'date',
    ];

    protected $appends = [
        'is_family_viewer',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Automatically assign admin_customer_id for primary members only
        static::creating(function ($customer) {
            if ($customer->isFamilyViewer()) {
                $customer->admin_customer_id = null;
                return;
            }

            if (is_null($customer->admin_customer_id)) {
                $lastCustomer = static::where('admin_id', $customer->admin_id)
                    ->whereNull('parent_customer_id')
                    ->orderBy('admin_customer_id', 'desc')
                    ->first();

                $customer->admin_customer_id = $lastCustomer ? $lastCustomer->admin_customer_id + 1 : 1;
            }
        });
    }

    public function scopePrimaryMembers($query)
    {
        return $query->where(function ($q) {
            $q->where('role', 'primary')->orWhereNull('role');
        })->whereNull('parent_customer_id');
    }

    public function isFamilyViewer(): bool
    {
        return $this->role === 'family_viewer' || !is_null($this->parent_customer_id);
    }

    public function getIsFamilyViewerAttribute(): bool
    {
        return $this->isFamilyViewer();
    }

    public static function resolveMediaUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'uploads/')) {
            return asset($path);
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    public function getImageUrlAttribute(): ?string
    {
        return self::resolveMediaUrl($this->image);
    }

    public function getBackgroundImageUrlAttribute(): ?string
    {
        return self::resolveMediaUrl($this->background_image);
    }

    public function effectiveCustomerId(): int
    {
        return ($this->isFamilyViewer() && $this->parent_customer_id)
            ? (int) $this->parent_customer_id
            : (int) $this->id;
    }

    public function getPermissionsArray(): array
    {
        $isViewer = $this->isFamilyViewer();

        return [
            'role' => $isViewer ? 'family_viewer' : 'primary',
            'is_family_viewer' => $isViewer,
            'can_register_events' => !$isViewer,
            'can_modify_events' => !$isViewer,
            'can_make_payments' => !$isViewer,
            'can_edit_profile' => !$isViewer,
            'can_manage_family' => !$isViewer,
            'can_vote_polls' => !$isViewer,
            'can_view_events' => true,
            'can_view_directory' => true,
            'can_view_birthdays_anniversaries' => true,
        ];
    }

    public function parentCustomer()
    {
        return $this->belongsTo(Customer::class, 'parent_customer_id');
    }

    public function familyViewers()
    {
        return $this->hasMany(Customer::class, 'parent_customer_id');
    }

    public function linkedFamilyMember()
    {
        return $this->belongsTo(FamilyMember::class, 'family_member_id');
    }

    public function admin(){
        return $this->belongsTo(Admin::class);
    }

    public function village(){
        return $this->belongsTo(Village::class, 'village_id', 'id');
    }

    public function customerPlans(){
        return $this->hasMany(CustomerPlan::class);
    }
    
    public function activeCustomerPlan(){
        return $this->hasOne(CustomerPlan::class)->where('status', 'active');
    }

    public function familyMembers(){
        return $this->hasMany(FamilyMember::class);
    }

    /**
     * Get all RSVPs made by this customer
     */
    public function eventRsvps()
    {
        return $this->hasMany(EventRSVP::class);
    }

    public function eventProgrammeRegistrations()
    {
        return $this->hasMany(EventProgrammeRegistration::class, 'customer_id');
    }
    
    public function notifications()
    {
        return $this->hasMany(\App\Models\Notification::class);
    }
    public function viewers()
    {
        return $this->belongsToMany(
            Customer::class,
            'customer_views',
            'customer_id',
            'user_id'
        );
    }

}