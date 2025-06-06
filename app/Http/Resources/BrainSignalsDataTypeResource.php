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
            "id"            => $this->id,
            "name"          => $this->name,
            "studytypeid"   => $this->study_type_id,
            "createdby"     => $this->createdby,
            "lastupdatedby" => $this->lastupdatedby
        ];
    }

    public function StudyModelView(){
        return [
            "id"            => $this->id,
            "name"          => $this->name,
        ];
    }
}
