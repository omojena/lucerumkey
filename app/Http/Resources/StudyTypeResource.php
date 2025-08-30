<?php

namespace App\Http\Resources;

use App\Models\TargetActivity;
use Exception;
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
        // Decodificar el JSON a un array
        $TargetActivity = json_decode($this->target_activity, true); // true para obtener un array asociativo
        $targetactivity = []; // Variable para almacenar las instancias encontradas 

        // Verificar si la decodificación fue exitosa y es un array
        if (is_array($TargetActivity)) {
            foreach ($TargetActivity as $target) {
                // Buscar cada ID en el modelo TargetActivity
                $targetInstance = TargetActivity::find($target);
                if ($targetInstance) {
                    $targetactivity[] = $targetInstance; // Almacenar la instancia encontrada
                }
            }
        }
        
        return [
             "id"                => $this->id ?? null,
            "name"              => $this->name ?? null,
            "TargetActivity"    => $targetactivity ?? null, 
            "createdby"         => $this->createdby ?? null,
            "ownercompany"      => $this->ownercompany ?? null,
            "lastupdatedby"     => $this->lastupdatedby ?? null,
            "created_at"        => $this->created_at ?? null,
            "updated_at"        => $this->updated_at ?? null
        ];
    }

    public function StudyModelview(){
        return [
            "id"                => $this->id ?? null,
            "name"              => $this->name ?? null
        ];
    }
}
