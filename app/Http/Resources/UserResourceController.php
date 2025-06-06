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
            "id"         => $this->id,
            "companyid" => $this->company_id,
            "email"     => $this->Email ? $this->Email->email : null,
            "username"  => $this->username,
            "uid"       => $this->uid,
            "role"      => $this->role,
            "name"      => $this->name,
            "firstname" => $this->firstname,
            "lastname"  => $this->lastname,
            "dob"       => $this->dob,
            "verified" =>  $this->verified,
        ];
    }
}
