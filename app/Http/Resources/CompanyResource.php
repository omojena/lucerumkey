<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id" => $this->id,
            "companyname" => $this->companyname,
            "uid" => $this->uid,
            "countryoforigin" => $this->countryoforigin,
            "address" => $this->address,
            "registeringcode" => $this->registeringcode,
            "codecreationdate" => $this->codecreationdate,
            "expirydate" => $this->expirydate,
            "createdby" => $this->createdby,    
            "lastupdatedby" => $this->lastupdatedby,    
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at,
        ];
    }
}
