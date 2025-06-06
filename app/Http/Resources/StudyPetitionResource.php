<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudyPetitionResource extends JsonResource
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
            "name"          => $this->name ,
            "status"        => $this->status,
            "valid"         => $this->valid,
            "createdby"     => $this->createdby,
            "ownercompany"  => $this->ownercompany,
            "lastupdatedby" => $this->lastupdatedby,            
            "createdBefore" => $this->created_at,
            "createdAfter"  => $this->updated_at,
        ];
    }
}
