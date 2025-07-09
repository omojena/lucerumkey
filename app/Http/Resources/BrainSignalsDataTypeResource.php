<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrainSignalsDataTypeResource extends JsonResource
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
            "studytypeid"   => $this->study_type_id ?? null,
            "createdby"     => $this->createdby ?? null,
            "lastupdatedby" => $this->lastupdatedby ?? null,
        ];
    }

    public function StudyModelView(){
        return [
            "id"            => $this->id ?? null,
            "name"          => $this->name ?? null,
        ];
    }
}
