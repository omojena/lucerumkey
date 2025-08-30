<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubjectAnalysisResource extends JsonResource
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
            "studyid"       => $this->study_id ?? null,
            "ownercompanyStudy" => $this->Study->ownercompany ?? null,
            "analysisid"    => $this->analysis_id ?? null,
            "studyversion"  => $this->studyversion ?? null,
            "subjectid"     => $this->subject_id ?? null,
            "eegid"         => $this->eeg_id ?? null,
            "invalid"       => $this->invalid ?? null,
            "filepath"      => $this->filepath ?? null,
            "createdby"     => $this->createdby ?? null,
            "lastupdatedby" => $this->lastupdatedby ?? null,
            "ownercompany"  => $this->ownercompany ?? null,
            "created_at"    => $this->created_at ?? null,
            "updated_at"    => $this->updated_at ?? null
        ];
    }
}
