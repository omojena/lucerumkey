<?php

namespace App\Services;

use App\Http\Resources\CompoundResources;
use App\Models\Dosage;
use App\Models\Compound;
use App\Models\ExperimentalCondition;
use Illuminate\Support\Facades\Auth;

class CompoundService
{
    public function getCompoundsByExperimental($dosageid){
        $list_dosages = Dosage::where('is_deleted', false)
                            ->where('ownercompany', Auth::user()->company_id)
                            ->whereIn('id', (array)$dosageid)
                            ->with(['Compound']) // Eager load de relaciones
                            ->get();


        // Obtener todos los nombres de compounds únicos y limpios
        $compound_names = $list_dosages->pluck('Compound.name')->filter()->unique()->implode(', ');
        // Obtener el study_id (usamos el del primer dosage)
        $study_id = optional($list_dosages->first())->study_id;

        $result = (object)[
                'compound_names' => [$compound_names],
                'study_id'       => $study_id,
            ];

        return $result;
                                                
    }
    
}
