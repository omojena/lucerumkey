<?php

namespace App\Http\Controllers;

use App\Models\Compound;
use App\Models\CompoundClass;
use App\Models\CompoundSubclass;
use App\Models\Dosage;
use App\Models\DoseRoute;
use App\Models\ExperimentalCondition;
use App\Models\Group;
use App\Models\LevelUnit;
use App\Models\Log;
use App\Models\Specie;
use App\Models\Strain;
use App\Models\Study;
use App\Models\StudyDesign;
use App\Models\Subject;
use App\Models\TimePoint;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests; 


    public function logs($id, $op, $message, $route){
        Log::create([
                'route' => $route,
                'operation' => $op,
                'entity_id' => $id,
                'message' => $message,
        ]);
    }

    public function deleteSpeciesCascade(Specie $specie){
        $specie->subject()->update(
            [
            'is_deleted' => true,
            'deleted_at' => Carbon::now()
        ]);
    }
    public function deleteStrainCascade(Strain $strain){
        $strain->subject()->update(
            [
            'is_deleted' => true,
            'deleted_at' => Carbon::now()
        ]);
    }
    public function deleteGroupCascade(Group $group){
        $group->subject()->update(
            [
            'is_deleted' => true,
            'deleted_at' => Carbon::now()
        ]);
        $group->experimental()->update(
            [
            'is_deleted' => true,
            'deleted_at' => Carbon::now()
        ]);
    }
    public function deleteTimePointCascade(TimePoint $timePoint){
        $timePoint->Experimental()->update(
            [
            'is_deleted' => true,
            'deleted_at' => Carbon::now()
        ]);
    }
    public function deleteLevelUnitCascade(LevelUnit $levelUnit){
        $levelUnit->dosage()->update(
            [
            'is_deleted' => true,
            'deleted_at' => Carbon::now()
        ]);
    }
    public function deleteDoseRouteCascade(DoseRoute $doseRoute){
        $doseRoute->dosage()->update(
            [
            'is_deleted' => true,
            'deleted_at' => Carbon::now()
        ]);
    }
    public function deleteCompoundClassCascade(CompoundClass $compoundClass){
        $compoundClass->compounds()->update(
            [
            'is_deleted' => true,
            'deleted_at' => Carbon::now()
        ]);
    }
    public function deleteCompoundSubClassCascade(CompoundSubclass $compoundSubclass){
        $compoundSubclass->compounds()->update(
            [
            'is_deleted' => true,
            'deleted_at' => Carbon::now()
        ]);
    }
    public function deleteStudyDesignCascade(StudyDesign $studyDesign){
        $studyDesign->study()->update(
            [
            'is_deleted' => true,
            'deleted_at' => Carbon::now()
        ]);
    }



    /*public function deleteSubjectCascade($fore_key, $id){
        // Actualizar los registros Subject relacionados
        $subjects = Subject::where($fore_key, $id)->get();
        foreach ($subjects as $subject) {
            $subject->is_deleted = true;
            $subject->deleted_at = Carbon::now();
            $subject->save();
        }

    }*/


    
}



/*
  $routeName = explode('/', request()->url());
  $routeName = implode('/', array_slice($routeName, 0, -1));
  $routeName = basename($routeName);        
 */