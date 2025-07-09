<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AllStudiesResource extends JsonResource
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
            "user_id" => $this->Users->id ?? null,
            "user_name" => $this->Users->username ?? null,
        ];
    }
}
