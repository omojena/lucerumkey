<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudyType extends Model
{
    use HasFactory;

    protected $fillable =[
        'name',
        'target_activity',
        'createdby',
        'ownercompany',
        'lastupdatedby',
        'created_at',
        'updated_at'
    ];

    protected $hidden = [
        'is_deleted',
        
    ];

    /**Relations */
    public function Study() {
        return $this->hasMany(Study::class,'id');
    }

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function TargetActivity() {
        return $this->belongsTo(TargetActivity::class,'id');
    }

    

    
}
