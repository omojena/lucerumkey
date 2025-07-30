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
        $ECGFiles = new StudyEcgResource($this->ECGFiles);
        
                
        return [
            "id"                => $this->id ?? null,
            'typeid'            => $studyTypeResource ? $studyTypeResource->StudyModelView() : null,  
            "designid"          => $this->design_id ?? null,
            "analysisTypeId"    => $targetactivity ?? null,
            "datatypeid"        => $this->datatype_id ?? null,
            "brainsigdatatype"  => $this->brian_sig_data_type_id ?? null,
            "biosignalid"       => $this->bio_signal_id ?? null,
            "configid"          => $this->config_id ?? null,            
            "name"              => $this->name ?? null,
            "studyresultstate"              => $this->studyresultstate ?? null,
            "uid"               => $this->uid ?? null,
            "version"           => $this->version ?? null,
            "state"             => $this->state ?? null,
            "locked"            => $this->locked ?? null,
            "lockedby"          => $this->lockedby ?? null,
            "userlocked"        => $this->UsersLocked?->username ?? null,
            "lockedmoment"      => $this->lockedmoment ?? null,
            "datacollectionf"   => $this->datacollectionf ?? null,
            "valid"             => $this->valid ?? null,
            "batchfileaddress"  => $this->StudySubjectFile ? new StudySubjectFileResource($this->StudySubjectFile) : null,
            "study_ecg_file"    => $this->ECGFiles ? StudyEcgResource::collection($this->ECGFiles) : [],
            "StudyConfig"       => $this->studyConfig ? new StudyConfigResource($this->studyConfig) : null,            
            "createdby"         => $this->createdby,
            "ownercompany"      => $this->ownercompany, 
            "lastupdatedby"     => $this->lastupdatedby,
            "created_at"        => $this->created_at,
            "updated_at"        => $this->updated_at,
        ];
    }
}
