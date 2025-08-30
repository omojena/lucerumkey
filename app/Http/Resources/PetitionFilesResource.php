<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PetitionFilesResource extends JsonResource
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
            "study_petition_id"   => $this->study_petition_id ?? null,
            "file"          => $this->file ?? null,
            'filetype'      => $this->filetype ?? null,
            'filesize'      => $this->filesize ?? null,
            'createdby'     => $this->createdby ?? null,
            'ownercompany'  => $this->ownercompany ?? null,
            'valid'         => $this->valid ?? null,
            'status'        => $this->status ?? null,
            "created_at"    => $this->created_at ?? null,
            "updated_at"    => $this->updated_at ?? null
        ];
    }
}
