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
            "id"            => $this->id,
            "studyid"       => $this->study_id,
            "file"          => $this->file,
            "filepath"      => $this->filepath,
            "filesize"      => $this->filesize,
            "createdby"     => $this->createdby,
            "lastupdatedby" => $this->lastupdatedby,
            "ownercompany"  => $this->ownercompany,
        ];
    }

    public function StudyReport(){
        return [
            "id"            => $this->id,
            "file"          => $this->file,
            "studyid"       => $this->study_id,
            "uploaded_date"       => $this->created_at,
        ];
    }
}
