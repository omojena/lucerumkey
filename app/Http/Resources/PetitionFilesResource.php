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
            "id"            => $this->id,
            "file"          => $this->file,
            'filetype'      => $this->filetype,
            'filesize'      => $this->filesize,
            'createdby'     => $this->createdby,
            'ownercompany'  => $this->ownercompany,
            'valid'         => $this->valid,
            'status '       => $this->status
        ];
    }
}
