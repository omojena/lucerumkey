<?php

namespace App\Http\Resources;

use App\Models\DoseConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudyConfigResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"                    => $this->id ?? null,
            "studyid"               => $this->study_id ?? null,
            "investigationtypeid"   => $this->investigationtype_id ?? null,
            "extraconfig"           => $this->extraconfig ?? null,
            "createdby"             => $this->createdby ?? null,
            "ownercompany"          => $this->ownercompany ?? null,
            "created_at"            => $this->created_at ?? null,
            "updated_at"            => $this->updated_at ?? null,       
            "applicationdoseconfig"  => new DoseConfigResource($this->ApplicationDoseConfig) ?? null
        ];
    }
}
