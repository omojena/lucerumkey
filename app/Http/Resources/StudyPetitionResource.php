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
            "id"            => $this->id ?? null,
            "name"          => $this->name ?? null ,
            "status"        => $this->status ?? null,
            "valid"         => $this->valid ?? null,
            "createdby"     => $this->createdby ?? null,
            "ownercompany"  => $this->ownercompany ?? null,
            "lastupdatedby" => $this->lastupdatedby ?? null,            
            "created_at"    => $this->created_at ?? null,
            "updated_at"    => $this->updated_at ?? null,
        ];
    }
}
