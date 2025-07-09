<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubjectResources extends JsonResource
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
            "uid"               => $this->uid ?? null,
            "studyid"           => $this->study_id ?? null,
            "ownercompanyStudy" => $this->Study->ownercompany ?? null,
            "speciesid"         => $this->species_id ?? null,
            "strainid"          => $this->strain_id ?? null,
            "geneticmodtype"    => $this->geneticmodtype ?? null,
            "groupid"           => $this->group_id ?? null,
            "sex"               =>$this->sex ?? null,
            "age"               =>$this->age ?? null,
            "ageunit"           => $this->ageunit ?? null,
            "dob"               => $this->dob ?? null,
            "acclimationlength" => $this->acclimationlength ?? null,
            "acclimationlengthUnit" => $this->acclimationlengthUnit ?? null,
            "clinicalstatus"    => $this->clinicalstatus ?? null,
            "active"            => $this->active ?? null,
            "createdby"         => $this->createdby ?? null,
            "ownercompany"      => $this->ownercompany ?? null,
            "lastupdatedby"     => $this->lastupdatedby ?? null,
            "created_at"        => $this->created_at,
            "updated_at"        => $this->updated_at ?? null,
            "study"             => $this->Study ?? null,
            "species"           => $this->Specie ?? null,
            "strain"            => $this->Strain ?? null,
        ];
    }
}
