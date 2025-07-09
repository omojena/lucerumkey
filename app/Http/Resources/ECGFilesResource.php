<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ECGFilesResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"            => $this->id,
            "studyid"       => $this->study_id,
            "ownercompanyStudy" => $this->Study ? $this->Study->ownercompany : null,            
            "file"          => $this->file,
            "filepath"      => $this->filepath,
            "filesize"      => $this->filesize,
            "createdby"     => $this->createdby,
            "lastupdatedby" => $this->lastupdatedby,
            "ownercompany"  => $this->ownercompany
        ];
    }

    public function StudyResource(){
        return [
            "id"            => $this->id,
            "filepath"      => $this->filepath,
        ];
    }
}
