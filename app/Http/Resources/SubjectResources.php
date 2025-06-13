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
            "id"                => $this->id,
            "uid"               => $this->uid,
            "studyid"           => $this->study_id,
            "ownercompanyStudy" => $this->Study->ownercompany,
            "speciesid"         => $this->species_id,
            "strainid"          => $this->strain_id,
            "geneticmodtype"    => $this->geneticmodtype,
            "groupid"           => $this->group_id,
            "sex"               =>$this->sex,
            "age"               =>$this->age,
            "ageunit"           => $this->ageunit,
            "dob"               => $this->dob,
            "acclimationlength" => $this->acclimationlength,
            "acclimationlengthUnit" => $this->acclimationlengthUnit,
            "clinicalstatus"    => $this->clinicalstatus,
            "active"            => $this->active,
            "createdby"         => $this->createdby,
            "ownercompany"      => $this->ownercompany,
            "lastupdatedby"     => $this->lastupdatedby,
            "created_at"        => $this->created_at,
            "updated_at"        => $this->updated_at,
            "study"             => $this->Study,
            "species"           => $this->Specie,
            "strain"            => $this->Strain,
        ];
    }
}
