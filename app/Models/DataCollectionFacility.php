<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DataCollectionFacility extends Model
{
    use HasFactory;
    protected $fillable =[
        'name',
        'createdby',
        'lastupdatedby',
        'created_at',
        'updated_at',        
    ];

    protected $hidden = [
        'deleted_at',
        'is_deleted',
    ];

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }


    public function Study() {
        return $this->hasOne(Study::class,'study_id'); 
    }
}
