<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use PhpParser\Node\Expr\FuncCall;

class AnalysisApprovalResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id"            => $this->id ?? null,
            "analysisid"    => $this->analysisid ?? null,
            "approvalstep"  => $this->approvalstep ?? null,
            "status"        => $this->status ?? null,
            "approvaldate"  => $this->approvaldate ?? null,
            "notes"         => $this->notes ?? null,
            "approvedby"    => $this->approvedby ?? null,
            "createdby"     => $this->createdby ?? null,
            "lastupdatedby" => $this->lastupdatedby ?? null,
            "ownercompany"  => $this->ownercompany ?? null,

        ];
    }

    public function Approvals()
    {
        return [
            "id"            => $this->id,
            "status"        => $this->status,
            "approvaldate"  => $this->approvaldate,
            "notes"         => $this->notes,
            "approvedby"    => $this->approvedby,
        ];
    }

    public function CreatedorUpdate()
    {
        return [
            "id"            => $this->id,
            "analysisid"    => $this->analysisid,
            "approvalstep"  => $this->approvalstep,
            "status"        => $this->status,
            "approvaldate"  => $this->approvaldate,
            "notes"         => $this->notes,
            "approvedby"    => $this->approvedby,
            'creationdate'    => $this->created_at,
            'createdby'    => $this->createdby,
            'lastupdatedby'    => $this->lastupdatedby,
        ];
        
    }
}
