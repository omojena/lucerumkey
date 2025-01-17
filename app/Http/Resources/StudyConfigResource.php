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
            "id"                    => $this->id,
            "studyid"               => $this->study_id,
            "investigationtypeid"   => $this->investigationtype_id,
            "extraconfig"           => $this->extraconfig,
            "createdby"             => $this->createdby,
            "ownercompany"          => $this->ownercompany,
            "created_at"            => $this->created_at,
            "updated_at"            => $this->updated_at,       
            "applicationdoseconfig"  => new DoseConfigResource($this->ApplicationDoseConfig)
        ];
    }
}
