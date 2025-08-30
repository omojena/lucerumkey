<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResourceController extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"         => $this->id ?? null,
            "companyid" => $this->company_id ?? null, 
            "email"     => $this->Email ? $this->Email->email : null,
            "username"  => $this->username ?? null,
            "uid"       => $this->uid ?? null,
            "role"      => $this->role ?? null,
            "name"      => $this->name ?? null,
            "firstname" => $this->firstname ?? null,
            "lastname"  => $this->lastname ?? null,
            "dob"       => $this->dob ?? null,
            "verified" =>  $this->verified ?? null,
        ];
    }
}
