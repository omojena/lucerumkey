<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompoundSubclass extends Model
{
    use HasFactory;

     protected $fillable =[
        'name', 'uid',
        'createdby', 'ownercompany',
        'lastupdatedBy', 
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

    public function Compounds(){
        return $this->hasMany(Compound::class,'compoundsubclass_id');
    }
}
