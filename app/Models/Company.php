<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Traits\AuditTrait;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Company extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable =[
        'companyname',
        'uid', 
        'countryoforigin',
        'address',
        'registeringcode',
        'codecreationdate',
        'expirydate',
        'createdby',
        'lastupdatedby',
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
        
    ]; 

    /**Relations */
    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Study(){
        return $this->hasMany(Study::class,'id');
    }

    public function Group(){
        return $this->hasMany(Group::class,'id');
    }

    public function Subject() {
        return $this->hasMany(Subject::class,'id');
    }

    public function StudySubjectFile() {
        return $this->belongsTo(StudySubjectFile::class,'id');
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
