<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupResource extends JsonResource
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
            "studyid"       => $this->study_id ?? null,
            "ownercompanyStudy" => $this->Study->ownercompany ?? null,
            "index"         => $this->index ?? null,
            "createdby"     => $this->createdby ?? null,
            "lastupdatedby" => $this->lastupdatedby ?? null,
            "ownercompany"  => $this->ownercompany ?? null,
            "created_at"    => $this->created_at ?? null,
            "updated_at"    => $this->updated_at ?? null
        ];
    }
}
