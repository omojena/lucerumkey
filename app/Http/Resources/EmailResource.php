<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"        => $this->id,
            "userid"    => $this->user_id,
            "email"     => $this->email,
            "verified"  => $this->verified,
            "confirmed" => $this->confirmed,
            "createdby" => $this->createdby,
            "lastupdatedby"     => $this->lastupdatedby,
            "expirydate"        => $this->expirydate,
            "verificationcode"  => $this->verificationcode,
        ];
    }
}
