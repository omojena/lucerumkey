<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ECGFilesSubjectReesources extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"                        => $this->id,
            "name"                      => $this->name,
            "subjectid"                 => $this->subject_id, 
            "studyid"                   => $this->study_id,
            "ownercompanyStudy"         => $this->Study->ownercompany,
            "experimentalconditionid"   =>  $this->experimentalcondition_id,
            "filepath"                  => $this->filepath,
            "filesize"                  => $this->filesize,
            //"analysisstate"           => $this->analysisstate,
            //"lastanalysiserror"       => $this->lastanalysiserror,
            "createdby"     => $this->createdby,
            "lastupdatedby" => $this->lastupdatedby,
            "ownercompany"  => $this->ownercompany,
            "created_at"    => $this->created_at,
            "updated_at"    => $this->updated_at
        ];
    }
}
