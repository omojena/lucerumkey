<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DosageResources extends JsonResource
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
            "name"          => $this->name,
            "studyid"      => $this->study_id,
            "ownercompanyStudy" => $this->Study->ownercompany,
            "routeid"      => $this->route_id,
            "compoundid"   => $this->compound_id,
            "level"         => $this->level,
            "levelunit"     => $this->levelunit_id,
            "createdby"     => $this->createdby,
            "ownercompany"  => $this->ownercompany,
            "lastupdatedby" => $this->lastupdatedby,
            "created_at"    => $this->created_at,
            "updated_at"    => $this->updated_at,
            "route"         => $this->DoseRoute,
            //"levelUnit"     => $this->LevelUnit,
        ];
    }
    
}
