<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TargetActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'target_activity', 'deleted_at'
    ];
    protected $hidden = [
        'is_deleted',
    ]; 

    /**Relations */
    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function StudyType(){
        return $this->hasManyThrough(StudyType::class,'target_activity');
    }
}
