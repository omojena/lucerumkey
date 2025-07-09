<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudySubjectFileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
                "id" => $this->id ?? null,
                //"study_id": 2,
                //"file": "laravel-websocket.rar",
                "path" => $this->path ?? null,
                /*"createdby": 1,
                "lastupdatedby": 1,
                "ownercompany": null,
                "created_at": "2025-04-24T04:22:37.000000Z",
                "updated_at": "2025-04-24T04:22:37.000000Z",
                "deleted_at": null*/
        ];
    }
}
