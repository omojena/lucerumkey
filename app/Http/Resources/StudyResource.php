<?php

namespace App\Http\Resources;

use App\Models\AnalysisType;
use App\Models\StudySubjectFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Decodificar el JSON a un array
        $TargetActivity = $this->analysis_type_id; // true para obtener un array asociativo
        $targetactivity = []; // Variable para almacenar las instancias encontradas 

        // Verificar si la decodificación fue exitosa y es un array
        if (is_array($TargetActivity)) {
            foreach ($TargetActivity as $target) {
                // Buscar cada ID en el modelo TargetActivity
                $targetInstance = AnalysisType::find($target);
                if ($targetInstance) {
                    $targetactivity[] = new AnalysisTypeResource($targetInstance) ; // Almacenar la instancia encontrada
                }
            }
        }
        $studyTypeResource = new StudyTypeResource($this->StudyType);
        $briansigdatatypeResource = new BrainSignalsDataTypeResource($this->BrainSigDataType);
        $BiosignalResource = new BiosignalResource($this->BioSignals);
        
                
        return [
            "id"                => $this->id,
            'typeid'            => $studyTypeResource->StudyModelView(),  
            "designid"          => $this->design_id,
            "analysisTypeId"    => $targetactivity,
            "datatypeid"        => $this->datatype_id,
            "brainsigdatatype"  => $this->brian_sig_data_type_id,
            //"biosignalid"       => $BiosignalResource,
            "biosignalid"       => $this->bio_signal_id,
            "configid"          => $this->config_id,            
            "name"              => $this->name,
            "uid"               => $this->uid,
            "version"           => $this->version,
            "state"             => $this->state,
            "locked"            => $this->locked,
            "lockedby"          => $this->lockedby,
            "userlocked"         => $this->UsersLocked ? $this->UsersLocked->username : null,
            "lockedmoment"      => $this->lockedmoment,
            "datacollectionf"   => $this->datacollectionf,
            "valid"             => $this->valid,
            "batchfileaddress"  => new StudySubjectFileResource($this->StudySubjectFile),
            "study_ecg_file"    => new StudyEcgResource($this->ECGFiles),
            "StudyConfig"       => new StudyConfigResource($this->studyConfig),            
            "createdby"     => $this->createdby,
            "ownercompany"  => $this->ownercompany, 
            "lastupdatedby" => $this->lastupdatedby,
            "created_at"    => $this->created_at,
            "updated_at"    => $this->updated_at
        ];
    }
}
