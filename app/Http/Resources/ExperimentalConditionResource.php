<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExperimentalConditionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [ 
            "id"            =>  $this->id ?? null,
            "dosageid"      => $this->dosage_id ?? null,
            "studyid"       => $this->study_id ?? null,
            "ownercompanyStudy" => $this->Study->ownercompany ?? null,
            "timepointid"   => $this->timepoint_id ?? null,
            "group_id"      => $this->group_id ?? null,
            "createdby"     => $this->createdby ?? null,
            "lastupdatedby" => $this->lastupdatedby ?? null,
            "ownercompany"  => $this->ownercompany ?? null,
            "created_at"     => $this->created_at ?? null,
            "updated_at"    => $this->updated_at ?? null
    ];
    }
}
