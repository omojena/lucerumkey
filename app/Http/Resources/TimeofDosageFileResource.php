<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TimeofDosageFileResource extends JsonResource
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
            "ownercompanyStudy" => $this->Study->ownercompany,
            "file"          => $this->file,
            "filesize"          => $this->filesize,
            "path"          => $this->path,
            "createdby"     => $this->createdby,
            "lastupdatedby" => $this->lastupdatedby,
            "ownercompany"  => $this->ownercompany

        ];
    }
}
