<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResultFilesResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"        => $this->id,
            "studyid"   => $this->study_id,
            "studyversion"  => $this->studyversion,
            "filepath"      => $this->filepath,
            "analysisid"    => $this->analysis_id,
            "createdby"     => $this->createdby,
            "lastupdatedby" => $this->lastupdatedby,
            "ownercompany"  => $this->ownercompany,
            "created_at"    => $this->created_at,
            "updated_at"    => $this->updated_at 
        ];
    }
}
