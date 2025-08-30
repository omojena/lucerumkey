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
        'createdby'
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

}
