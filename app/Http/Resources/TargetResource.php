<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TargetResource extends JsonResource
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
            "name"              => $this->name ?? null,
            "targetclassid"    => $this->targetclass_id ?? null,
            "accession"         => $this->accession ?? null,
            "swissprotid"       => $this->swissprotid ?? null,
            "organism"          => $this->organism ?? null,
            "gene"              => $this->gene ?? null,
            "createdby"         => $this->createdby ?? null,
            "lastupdatedby"     => $this->lastupdatedby ?? null,
            "ownercompany"      => $this->ownercompany ?? null,
            "created_at"        => $this->created_at ?? null,
            "updated_at"        => $this->updated ?? null
        ];
    }
}
