<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Company extends Model
{
    use HasFactory;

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
    
}
