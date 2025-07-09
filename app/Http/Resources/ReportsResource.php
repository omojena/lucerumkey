<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"            => $this->id ?? null,
            "studyid"       => $this->study_id ?? null,
            "ownercompanyStudy" => $this->Study->ownercompany ?? null,
            "file"          => $this->file ?? null,
            "filepath"      => $this->filepath ?? null,
            "filesize"      => $this->filesize ?? null,
            "createdby"     => $this->createdby ?? null,
            "lastupdatedby" => $this->lastupdatedby ?? null,
            "ownercompany"  => $this->ownercompany ?? null,
        ];
    }

    public function StudyReport(){
        return [
            "id"            => $this->id,
            "file"          => $this->file,
            "studyid"       => $this->study_id,
            "ownercompanyStudy" => $this->Study->ownercompany,
            "uploaded_date"       => $this->created_at,
        ];
    }
}
