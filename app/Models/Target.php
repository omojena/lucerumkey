<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Target extends Model
{
    use HasFactory;

    protected $fillable =[
        'targetclass_id',
        'name',
        'accession',
        'swissprotid',
        'organism',
        'gene',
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

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function TargetClass() {
        return $this->hasOne(TargetClass::class,'targetclass_id');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function Compounds(){
        return $this->hasMany(Compound::class,'target_id');
    }
}
