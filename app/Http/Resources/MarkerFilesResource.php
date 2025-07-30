<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MarkerFilesResource extends JsonResource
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
            "eegId"         => $this->eeg_id ?? null,
            "studyId"         => $this->study_id ?? null,
            "filepath"      => $this->filepath ?? null,
            "filetype"      => $this->filetype ?? null,
            "creationdate"  => $this->created_at ?? null,
            "createdby"     => $this->createdby ?? null,
            "ownercompany"  => $this->ownercompany ?? null,
            "lastupdated"   => $this->updated_at ?? null,
            "lastupdatedBy" => $this->lastupdatedby ?? null
        ];

    }

    /**
     * resource by Eeg 
     */
    public function GetMarkertbyEeg(){
        return [
            "data" => [
            "id"            => $this->id,
            "eegId"         => $this->eeg_id,
            "filepath"      => $this->filepath,
            "filetype"      => $this->filetype,
            "creationdate"  => $this->created_at,
            "createdby"     => $this->createdby,
            "ownercompany"  => $this->ownercompany,
            "lastupdated"   => $this->updated_at,
            "lastupdatedBy" => $this->lastupdatedby
            ]
        ];
    }

    public function GetMarkertbyStudy(){
        return [
            "id"            => $this->id ?? null,
            "studyId"         => $this->study_id ?? null,
            "eegId"         => $this->eeg_id ?? null,
            "filepath"      => $this->filepath ?? null,
            "filetype"      => $this->filetype ?? null,
            "creationdate"  => $this->created_at ?? null,
            "createdby"     => $this->createdby ?? null,
            "ownercompany"  => $this->ownercompany ?? null,
            "lastupdated"   => $this->updated_at ?? null,
            "lastupdatedBy" => $this->lastupdatedby ?? null
        ];
    }
}
