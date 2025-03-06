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
            "id"            => $this->id,
            "requestid"     => $this->request_id,
            "notes"         => $this->notes,
            "state"         => $this->state,         
            "createdby"     => $this->createdby,     
            "ownercompany"  => $this->ownercompany,  
            "lastupdatedby" => $this->lastupdatedby,
            //"created_at"    => $this->created_at,
            //"updated_at"    => $this->updated_at,

        ];
    }
}
