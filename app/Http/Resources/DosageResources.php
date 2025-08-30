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
            "id"            => $this->id ?? null,
            "name"          => $this->name ?? null,
            "studyid"      => $this->study_id ?? null,
            "ownercompanyStudy" => $this->Study->ownercompany ? $this->Study->ownercompany : null,
            "routeid"      => $this->route_id ?? null,
            "compoundid"   => $this->compound_id ?? null,
            "level"         => $this->level ?? null,
            "levelunit"     => $this->levelunit_id ?? null,
            "createdby"     => $this->createdby ?? null,
            "ownercompany"  => $this->ownercompany ?? null,
            "lastupdatedby" => $this->lastupdatedby ?? null,
            "created_at"    => $this->created_at ?? null,
            "updated_at"    => $this->updated_at ?? null,
            "route"         => $this->DoseRoute ? $this->DoseRoute : null,
            //"levelUnit"     => $this->LevelUnit,
        ];
    }
    
}
