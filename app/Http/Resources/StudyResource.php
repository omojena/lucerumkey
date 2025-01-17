<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudyResource extends JsonResource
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
            "typeid"            => $this->type_id,
            "designid"          => $this->design_id,
            "datatype"          => $this->datatype_id,
            "configid"          => $this->config_id,
            "name"              => $this->name,
            "uid"               => $this->uid,
            "version"           => $this->version,
            "state"             => $this->state,
            "locked"            => $this->locked,
            "lockedby"          => $this->lockedby,
            "lockedmoment"      => $this->lockedmoment,
            "datacollectionf"   => $this->datacollectionf,
            "valid"             => $this->valid,
            "batchfileaddress"  => $this->batchfileaddress,
            "StudyConfig"       => new StudyConfigResource($this->studyConfig),            
            "createdby"     => $this->createdby,
            "ownercompany"  => $this->ownercompany, 
            "lastupdatedby" => $this->lastupdatedby,
            "created_at"    => $this->created_at,
            "updated_at"    => $this->updated_at
        ];
    }
}
