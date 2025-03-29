<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarkerFiles extends Model
{
    use HasFactory;

    protected $fillable =[
        'study_id', 'eeg_id', 'filepath','file', 'filetype','filesize', 'createdby', 'ownercompany', 
        'lastupdatedby', 'created_at', 'updated_at'
    ];

    protected $hidden = [
        'deleted_at',
        'is_deleted',
    ];

    public function Study() {
        return $this->hasOne(Study::class,'study_id');
    }

    public function EEG(){
        return $this->hasOne(EEG::class,'eeg_id');
    }

}
