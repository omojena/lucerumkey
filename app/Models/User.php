<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class User extends Authenticatable implements JWTSubject , AuditableContract
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, Auditable; 
    

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'firstname',
        'lastname',
        'username',
        'company_id',
        'uid',
        'role',
        'password',
        'verified',
        'dob',
        'createdby',
        'two_factor_enabled',
        'two_factor_method',
        'two_factor_secret',
        'two_factor_verified_at',
        'two_factor_recovery_codes',
        'two_factor_setup_at'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'is_deleted'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'two_factor_enabled' => 'boolean',
        'two_factor_verified_at' => 'datetime',
        'two_factor_setup_at' => 'datetime',
        'two_factor_recovery_codes' => 'array',
    ];

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    /*Relations*/
    public function Email(){
        return $this->hasOne(Email::class,'user_id');
    }

    public function Company(){
        return $this->belongsTo(Company::class,'company_id');
    }

    public function Study(){
        return $this->hasMany(Study::class,'lockedby');
    }

    public function hasRole($role)
    {
        return $this->roles->contains('role', $role);
    }

    public function transformAudit(array $data): array
    {
        $user = auth()->user();
        $data['companyname'] = $user?->Company->companyname ?? 'N/A'; // asegúrate de tener esa relación
        $data['username'] = $user?->username ?? 'N/A';
        $data['company_id'] = $user?->company_id;

        return $data;
    }

    public function audit()
    {
        return $this->hasMany(AuditCustom::class); // Ajusta según tu modelo de auditoría
    }

    /**
     * Two-factor codes relationship
     */
    public function twoFactorCodes()
    {
        return $this->hasMany(TwoFactorCode::class);
    }

    /**
     * Check if user has 2FA enabled
     */
    public function hasTwoFactorEnabled()
    {
        return $this->two_factor_enabled && $this->two_factor_verified_at;
    }

    /**
     * Check if user needs to complete 2FA setup
     */
    public function needsTwoFactorSetup()
    {
        return $this->two_factor_enabled && !$this->two_factor_verified_at;
    }

    /**
     * Get configured 2FA method
     */
    public function getTwoFactorMethod()
    {
        return $this->two_factor_method ?? config('auth.two_factor.default_method', 'email');
    }

    /**
     * Generate recovery codes
     */
    public function generateRecoveryCodes()
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = strtoupper(substr(md5(uniqid()), 0, 8));
        }
        
        $this->update(['two_factor_recovery_codes' => $codes]);
        return $codes;
    }

    /**
     * Verify recovery code
     */
    public function verifyRecoveryCode($code)
    {
        $codes = $this->two_factor_recovery_codes ?? [];
        $index = array_search(strtoupper($code), array_map('strtoupper', $codes));
        
        if ($index !== false) {
            unset($codes[$index]);
            $this->update(['two_factor_recovery_codes' => array_values($codes)]);
            return true;
        }
        
        return false;
    }

}
