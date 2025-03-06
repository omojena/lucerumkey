<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnalysisApproval extends Model
{
    use HasFactory;

    protected $fillable =[
        'analysisid',
        'approvalstep', 
        'status',
        'approvedby',
        'approvaldate',
        'notes',
        'createdby',
        'ownercompany',
        'lastupdatedby',
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
    ];

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function AnalysisRequest() {
        return $this->hasOne(AnalysisRequest::class,'request_id'); 
    }
}
