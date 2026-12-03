<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Notifications\NewResetPasswordNotification;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements Auditable, JWTSubject
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, AuditableTrait, SoftDeletes;

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new NewResetPasswordNotification($token));
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone_number',
        'address',

        'profile_path',
        'born_city',
        'born_date',
        'ktp_number',
        'photo_ktp_path',
        'fcm_token',
        'company_id',
        'user_scope',
        'is_company_admin',
        'department',
        'division',
        'allowed_modules',
    ];

    public const SCOPE_BEYOND_COMPANY = 'beyond_company';
    public const SCOPE_IN_COMPANY = 'in_company';

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_company_admin' => 'boolean',
        'allowed_modules' => 'array',
    ];

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    public function driver()
    {
        return $this->hasOne(Driver::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function isBeyondCompany(): bool
    {
        return $this->user_scope === self::SCOPE_BEYOND_COMPANY
            || $this->hasAnyRole(['super admin', 'Marka Logistik Superadmin', 'BSP Superadmin']);
    }

    public function isInCompany(): bool
    {
        return !$this->isBeyondCompany();
    }

    public function isSuperAdmin(): bool
    {
        return $this->isBeyondCompany();
    }

    public function isCompanyAdmin(): bool
    {
        if ($this->isBeyondCompany()) {
            return false;
        }

        return (bool) $this->is_company_admin || $this->hasRole('company admin');
    }

    public function scopeBeyondCompany($query)
    {
        return $query->where('user_scope', self::SCOPE_BEYOND_COMPANY);
    }

    public function scopeInCompany($query)
    {
        return $query->where(function ($q) {
            $q->where('user_scope', self::SCOPE_IN_COMPANY)
              ->orWhereNull('user_scope');
        });
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->user_scope)) {
                $user->user_scope = self::SCOPE_IN_COMPANY;
            }

            if ($user->user_scope === self::SCOPE_BEYOND_COMPANY) {
                $user->company_id = null;
                $user->is_company_admin = false;
            } elseif (empty($user->company_id)) {
                $user->company_id = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId() ?? 1;
            }
        });
    }

    public function scopeForActiveCompany($query)
    {
        $activeCompanyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId();
        if ($activeCompanyId) {
            $query->where($this->getTable() . '.company_id', $activeCompanyId);
        }
        return $query;
    }
}
