<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DoseRoute extends Model
{
    use HasFactory;

    protected $fillable =[
        'name',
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
    public function Dosage(){
        return $this->hasMany(Dosage::class,'route_id');
    }
}
