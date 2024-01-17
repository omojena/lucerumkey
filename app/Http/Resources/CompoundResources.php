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
            "id"                    => $this->id,
            "uid"                   => $this->uid,
            "effectonsleepid"       => $this->effectonsleep_id,
            "compoundclass_id"      => $this->compoundclass_id,
            "compoundsubclass_id"   => $this->compoundclass_id,
            "target_id"             => $this->target_id,
            "targetselectivity"     => $this->targetselectivity,
            "name"                  => $this->name,
            "synonyms"              => $this->synonyms,
            "tradenames"            => $this->tradenames,
            "chemicalstructure"     => $this->chemicalstructure,
            "casregistrynumber"     => $this->casregistrynumber,
            "indication"            => $this->indication,
            "description"           => $this->description,
            "bioactivity"           => $this->bioactivity,
            "abusepotential"        => $this->abusepotential,
            "createdby"             => $this->createdby,
            "ownercompany"          => $this->ownercompany,
            "lastupdatedby"         => $this->lastupdatedby,
            "created_at"            => $this->created_at,
            "updated_at"            => $this->updated_at,
            "efectonsleep"          => $this->EfectonSleep,
            "compoundclass"         => $this->CompoundClass,
            "compoundsubclass"      => $this->CompoundSubClass,
            "target"                => $this->Target,

        ];
    }
}
