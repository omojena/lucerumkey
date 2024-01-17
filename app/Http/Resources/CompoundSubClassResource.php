<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompoundSubClassResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id" => $this->id,
            "name" => $this->name,
            "uid" => $this->uid,
            "createdby" => $this->createdby,
            "lastupdatedby" => $this->lastupdatedby,
            "ownercompany" => $this->ownercompany,
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at
        ];
    }
}
