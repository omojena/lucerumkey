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
            'id'                => $this->id ?? null,
            'analysisid'        => $this->analysis_id ?? null,
            'eegid'             => $this->eeg_id ?? null,
            'analysisstate'     => $this->analysisstate ?? null,
            'lastanalysiserror' => $this->lastanalysiserror ?? null,
            'createdby'         => $this->createdby ?? null,
            'lastupdatedby'     => $this->lastupdatedby ?? null,
            'created_at'        => $this->created_at ?? null,
            'updated_at'        => $this->updated_at ?? null
        ];
    }
}
