<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompoundResources extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"                    => $this->id ?? null,
            "uid"                   => $this->uid ?? null,
            "effectonsleepid"       => $this->effectonsleep_id ?? null,
            "compoundclass_id"      => $this->compoundclass_id ?? null,
            "compoundsubclass_id"   => $this->compoundclass_id ?? null,
            "target_id"             => $this->target_id ?? null,
            "targetselectivity"     => $this->targetselectivity ?? null,
            "name"                  => $this->name ?? null,
            "synonyms"              => $this->synonyms ?? null,
            "tradenames"            => $this->tradenames ?? null,
            "chemicalstructure"     => $this->chemicalstructure ?? null,
            "casregistrynumber"     => $this->casregistrynumber ?? null,
            "indication"            => $this->indication ?? null,
            "description"           => $this->description ?? null,
            "bioactivity"           => $this->bioactivity ?? null,
            "abusepotential"        => $this->abusepotential ?? null,
            "createdby"             => $this->createdby ?? null,
            "ownercompany"          => $this->ownercompany ?? null,
            "lastupdatedby"         => $this->lastupdatedby ?? null,
            "created_at"            => $this->created_at ?? null,
            "updated_at"            => $this->updated_at ?? null,
            "efectonsleep"          => $this->EfectonSleep ? $this->EfectonSleep : null,
            "compoundclass"         => $this->CompoundClass ? $this->CompoundClass : null ,
            "compoundsubclass"      => $this->CompoundSubClass ? $this->CompoundSubClass : null,
            "target"                => $this->Target ? $this->Target : null,

        ];
    }
}
