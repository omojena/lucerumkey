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
            "id"            => $this->id,
            "eegId"         => $this->eeg_id,
            "filepath"      => $this->filepath,
            "filetype"      => $this->filetype,
            "creationdate"  => $this->created_at,
            "createdby"     => $this->createdby,
            "ownercompany"  => $this->ownercompany,
            "lastupdated"   => $this->updated_at,
            "lastupdatedBy" => $this->lastupdatedby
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
}
