<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Employee extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable=[
        'user_id',
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
        
    ];

    public function Users(){
        return $this->belongsTo(User::class,'user_id');
    }
}
