<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnalysisResource extends JsonResource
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
            "requestid"     => $this->request_id ?? null,
            "notes"         => $this->notes ?? null,
            "state"         => $this->state ?? null,         
            "createdby"     => $this->createdby ?? null,     
            "ownercompany"  => $this->ownercompany ?? null,  
            "lastupdatedby" => $this->lastupdatedby ?? null,
            //"created_at"    => $this->created_at,
            //"updated_at"    => $this->updated_at,

        ];
    }
}
