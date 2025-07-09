<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Dosage extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable =[
        'study_id', 'route_id', 'compound_id', 'name', 'level', 'levelunit_id', 'createdby',
        'ownercompany', 'lastupdatedby', 'created_at', 'updated_at', 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
    ];

    /**Relations */
    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    } 
    public function DoseRoute(){
        return $this->belongsTo(DoseRoute::class,'route_id'); 
    }

    public function Study(){
        return $this->belongsTo(Study::class,'study_id');
    }

    public function LevelUnit(){
        return $this->belongsTo(LevelUnit::class,'levelunit_id'); 
    }

    public function Compound(){
        return $this->belongsTo(Compound::class,'compound_id');
    }

    public function Company(){
        return $this->hasOne(Company::class,'ownercompany');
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
