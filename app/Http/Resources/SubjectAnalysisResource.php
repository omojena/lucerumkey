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
            "id"            => $this->id, 
            "studyid"       => $this->study_id,
            "ownercompanyStudy" => $this->Study->ownercompany,
            "analysisid"    => $this->analysis_id,
            "studyversion"  => $this->studyversion,
            "subjectid"     => $this->subject_id,
            "eegid"         => $this->eeg_id,
            "invalid"       => $this->invalid,
            "filepath"      => $this->filepath,
            "createdby"     => $this->createdby,
            "lastupdatedby" => $this->lastupdatedby,
            "ownercompany"  => $this->ownercompany,
            "created_at"    => $this->created_at,
            "updated_at"    => $this->updated_at
        ];
    }
}
