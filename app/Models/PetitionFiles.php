<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PetitionFiles extends Model implements AuditableContract
{
    use HasFactory , Auditable;

    protected $fillable =[
        'study_petition_id', 'filepath', 'file','filesize','filetype', 'createdby', 'ownercompany', 
        'lastupdatedby', 'created_at', 'updated_at', 'deleted_at'
    ];

    public function scopeByUserRole($query)
    {
        $user = Auth::user();

        if (in_array($user->role, [1, 2, 3])) {
            return $query->where('is_deleted', false)
                        ->where('ownercompany', $user->company_id);
        } elseif ($user->role == 4) {
            return $query->where('is_deleted', false);
        }

        return $query->whereRaw('1 = 0');
    }

    protected $hidden = [
        'is_deleted',
    ];

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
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
