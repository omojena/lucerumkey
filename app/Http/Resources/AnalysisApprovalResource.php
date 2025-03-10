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
            "id"            => $this->id,
            "analysisid"    => $this->analysisid,
            "approvalstep"  => $this->approvalstep,
            "status"        => $this->status,
            "approvaldate"  => $this->approvaldate,
            "notes"         => $this->notes,
            "approvedby"    => $this->approvedby,
            "createdby"     => $this->createdby,
            "lastupdatedby" => $this->lastupdatedby,
            "ownercompany"  => $this->ownercompany,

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
