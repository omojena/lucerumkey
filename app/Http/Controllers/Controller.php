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
use App\Traits\PaginationTrait;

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

    /**Species deleted cascade */
    public function deleteSpeciesCascade(Specie $specie){
        $specie->subject()->update(
            [
            'is_deleted' => true,
            'deleted_at' => Carbon::now()
        ]);
    }    
}



/*
  $routeName = explode('/', request()->url());
  $routeName = implode('/', array_slice($routeName, 0, -1));
  $routeName = basename($routeName);        
 */