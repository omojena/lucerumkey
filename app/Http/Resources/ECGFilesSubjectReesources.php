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
            "id"                        => $this->id ?? null,
            "name"                      => $this->name ?? null,
            "subjectid"                 => $this->subject_id ?? null, 
            "studyid"                   => $this->study_id ?? null,
            "ownercompanyStudy"         => $this->Study->ownercompany ? $this->Study->ownercompan : null,
            "experimentalconditionid"   =>  $this->experimentalcondition_id ?? null,
            "filepath"                  => $this->filepath ?? null,
            "filesize"                  => $this->filesize ?? null,
            //"analysisstate"           => $this->analysisstate,
            //"lastanalysiserror"       => $this->lastanalysiserror,
            "createdby"     => $this->createdby ?? null,
            "lastupdatedby" => $this->lastupdatedby ?? null,
            "ownercompany"  => $this->ownercompany ?? null,
            "created_at"    => $this->created_at ?? null,
            "updated_at"    => $this->updated_at ?? null
        ];
    }
}
