<?php

namespace App\Http\Resources;

use App\Models\TargetActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudyTypeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $TargetActivity = json_decode($this->target_activity);//decodificando el json
        $targetactivity = []; //variable para almacenar las instancias encontradas 
        
        foreach ($TargetActivity as $target) {
            $targetInstance = TargetActivity::find($target);
            if ($targetInstance) {
                $targetactivity[] = $targetInstance;
            }
        }
        return [
            "id"                => $this->id,
            "name"              => $this->name,
            "TargetActivity"    => $targetactivity,
            "createdby"         => $this->createdby,
            "ownercompany"      => $this->ownercompany,
            "lastupdatedby"     => $this->lastupdatedby,
            "created_at"        => $this->created_at,
            "updated_at"        => $this->updated_at
        ];
    }
}
