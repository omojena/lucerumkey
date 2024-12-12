<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnalysisType extends Model
{
    use HasFactory;
    
    protected $fillable =[
        'name', 'createdby', 'ownercompany', 'lastupdatedby', 'created_at', 'updated_at', 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
    ];

    public function Study(){
        return $this->hasMany(Study::class,'analysis_type_id');
    }
}
