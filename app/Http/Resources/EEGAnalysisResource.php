<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EEGAnalysisResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'analysisid'        => $this->analysis_id,
            'eegid'             => $this->eeg_id,
            'analysisstate'     => $this->analysisstate,
            'lastanalysiserror' => $this->lastanalysiserror,
            'createdby'         => $this->createdby,
            'lastupdatedby'     => $this->lastupdatedby,
            'created_at'        => $this->created_at,
            'updated_at'        => $this->updated_at
        ];
    }
}
