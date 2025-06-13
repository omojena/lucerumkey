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
            "id"                => $this->id,
            "studyid"           => $this->study_id,
            "ownercompanyStudy" => $this->Study->ownercompany,
            "studyconfigid"     => $this->study_config_id,
            "generalspeciesid"  => $this->general_species_id,
            "generalstrainid"   => $this->general_strain_id,
            "studyinitiationdate"   => $this->studyinitiationdate,
            //"age"               => $this->age,
            //"ageunit"           => $this->ageunit,
            "eeguploadtype"     => $this->eeguploadtype,
            "agedeterminationdate"     => $this->agedeterminationdate,
            "isagedateactive"   => $this->isagedateactive,
            "ownercompany"      => $this->ownercompany,
            "createdby"         => $this->createdby,
            "lastupdatedby"     => $this->lastupdatedby
        ];
    }
}
