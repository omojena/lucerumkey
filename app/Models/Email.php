<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Email extends Model implements AuditableContract
{
    use HasFactory, Notifiable, Auditable ; 

    protected $fillable = [ 
        'user_id', 'email', 'verificationcode', 'verified',  'codecreationdate', 'expirydate', 'creationdate', 'created_at',
        'updated_at', 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',        
    ];
    
    public function getHashedVerificationcodeAttribute()
    {
        return hash('sha256', $this->attributes['verificationcode']);
    }
    /*Relations */
    public function User(){
        return $this->belongsTo(User::class,'user_id');
    }

    public function transformAudit(array $data): array
    {
        $user = auth()->user();
        $data['companyname'] = $user?->Company->companyname ?? 'N/A'; // asegúrate de tener esa relación
        $data['username'] = $user?->username ?? 'N/A';
        $data['company_id'] = $user?->company_id;

        return $data;
    }
}
