<?php

namespace App\Services;

use App\Http\Resources\CompoundResources;
use App\Models\Dosage;
use App\Models\Compound;
use App\Models\ExperimentalCondition;
use App\Models\Study;
use Illuminate\Support\Facades\Auth;

class CompoundService
{
    public function getCompoundsByExperimental($studyid){
        $dosageid = ExperimentalCondition::where('is_deleted', false)
                                ->where('ownercompany', Auth::user()->company_id)
                                ->whereIn('study_id',(array)$studyid)
                                ->pluck('dosage_id')
                                ->unique()
                                ->values(); // Eager load
                                
        $list_dosages = Dosage::where('is_deleted', false)
                                ->where('ownercompany', Auth::user()->company_id)
                                ->whereIn('id', $dosageid) 
                                ->whereIn('study_id',(array)$studyid)                                
                                ->with(['Compound', 'Study']) // Eager load
                                ->get();


        $result = $list_dosages
                ->filter(fn($d) => $d->compound) // filtra dosages sin compound asociado
                ->groupBy('study_id')
                ->mapWithKeys(function ($group, $study_id) {
                    $compound_names = $group->pluck('compound.name')->filter()->unique()->values();

                    return [
                        'study_id' => $study_id,
                        'compound_names' => $compound_names
                    ];
                }); // Limpia los índices numéricos

            return $result;                                               
    }

    public function getCompoundsByDosage($dosageid,$studyid){
        $list_dosages = Dosage::where('is_deleted', false)
                                ->where('ownercompany', Auth::user()->company_id)
                                ->whereIn('study_id',(array)$studyid)                                
                                ->whereIn('id',$dosageid)                                
                                ->with(['Compound', 'Study']) // Eager load
                                ->get();


        $result = $list_dosages
                ->filter(fn($d) => $d->compound) // filtra dosages sin compound asociado
                ->groupBy('study_id')
                ->mapWithKeys(function ($group, $study_id) {
                    $compound_names = $group->pluck('compound.name')->filter()->unique()->values();

                    return [
                        'study_id' => $study_id,
                        'compound_names' => $compound_names
                    ];
                }); // Limpia l // Limpia los índices numéricos

            return $result;                                               
    }

    public function getCompoundStudyAdmin(){
        // Si el usuario es administrador, no se aplica filtro de empresa
                $study  = Study::Where('is_deleted',false)->with('StudyConfig','Users','UsersLocked','StudySubjectFile','ECGFiles')->get();        
                $study_ids = Study::where('is_deleted', false)
                                ->where('ownercompany', Auth::user()->company_id)
                                ->pluck('id');
                $list_name = [];
                $unique_elements = [];

                $valid_dosage_ids = ExperimentalCondition::where('is_deleted', false)
                                    ->where('ownercompany', Auth::user()->company_id)
                                    ->pluck('dosage_id')
                                    ->unique();

                foreach ($study_ids as $study_id) {
                $list_compounds_ids = Dosage::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $study_id)
                    ->whereIn('id', $valid_dosage_ids)
                    ->pluck('compound_id')
                    ->unique();

                $compounds = Compound::where('is_deleted', false)
                        ->where('ownercompany', Auth::user()->company_id)
                        ->whereIn('id', $list_compounds_ids)
                        ->get(['id', 'name']);

                foreach ($compounds as $compound) {
                    $element = [
                        'study_id'      => $study_id,
                        'compound_name' => $compound->name
                    ];

                    $key = $study_id . '-' . $compound->name;

                    if (!isset($unique_elements[$key])) {
                        $unique_elements[$key] = true;
                        $list_name[] = $element;
                    }
                }

            }
            return $list_name;
    }

    public function getCompoundStudyUsers(){
        // Si el usuario es administrador, no se aplica filtro de empresa
                $study  = Study::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)
                                ->with('StudyConfig','Users','UsersLocked','StudySubjectFile','ECGFiles')->get();        
                $study_ids = Study::where('is_deleted', false)
                                ->where('ownercompany', Auth::user()->company_id)
                                ->pluck('id');
                $list_name = [];
                $unique_elements = [];

                $valid_dosage_ids = ExperimentalCondition::where('is_deleted', false)
                                    ->where('ownercompany', Auth::user()->company_id)
                                    ->pluck('dosage_id')
                                    ->unique();

                foreach ($study_ids as $study_id) {
                $list_compounds_ids = Dosage::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $study_id)
                    ->whereIn('id', $valid_dosage_ids)
                    ->pluck('compound_id')
                    ->unique();

                $compounds = Compound::where('is_deleted', false)
                        ->where('ownercompany', Auth::user()->company_id)
                        ->whereIn('id', $list_compounds_ids)
                        ->get(['id', 'name']);

                foreach ($compounds as $compound) {
                    $element = [
                        'study_id'      => $study_id,
                        'compound_name' => $compound->name
                    ];

                    $key = $study_id . '-' . $compound->name;

                    if (!isset($unique_elements[$key])) {
                        $unique_elements[$key] = true;
                        $list_name[] = $element;
                    }
                }

            }
            return $list_name;
    }

    
}
