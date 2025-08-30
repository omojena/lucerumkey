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
            "id" => $this->id ?? null,
            "companyname" => $this->companyname ?? null,
            "uid" => $this->uid ?? null,
            "countryoforigin" => $this->countryoforigin ?? null,
            "address" => $this->address ?? null,
            "registeringcode" => $this->registeringcode ?? null,
            "codecreationdate" => $this->codecreationdate ?? null,
            "expirydate" => $this->expirydate ?? null,
            "createdby" => $this->createdby ?? null,    
            "lastupdatedby" => $this->lastupdatedby ?? null,    
            "created_at" => $this->created_at ?? null,
            "updated_at" => $this->updated_at ?? null,
        ];
    }
}
