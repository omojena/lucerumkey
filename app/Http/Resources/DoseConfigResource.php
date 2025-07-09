<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DoseConfigResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"                => $this->id ?? null,
            "studyid"           => $this->study_id ?? null,
            "ownercompanyStudy" => $this->Study->ownercompany,
            "studyconfigid"     => $this->study_config_id ?? null,
            "generalspeciesid"  => $this->general_species_id ?? null,
            "generalstrainid"   => $this->general_strain_id ?? null,
            "studyinitiationdate"   => $this->studyinitiationdate ?? null,
            //"age"               => $this->age,
            //"ageunit"           => $this->ageunit,
            "eeguploadtype"     => $this->eeguploadtype ?? null,
            "agedeterminationdate"     => $this->agedeterminationdate ?? null,
            "isagedateactive"   => $this->isagedateactive ?? null,
            "ownercompany"      => $this->ownercompany ?? null,
            "createdby"         => $this->createdby ?? null,
            "lastupdatedby"     => $this->lastupdatedby ?? null
        ];
    }
}
