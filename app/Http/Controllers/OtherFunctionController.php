<?php

namespace App\Http\Controllers;

use App\Http\Resources\DosageRouteResource;
use App\Http\Resources\InvestigationTypeResource;
use App\Http\Resources\LevelUnitResources;
use App\Http\Resources\StudyConfigResource;
use App\Http\Resources\StudyTypeResource;
use App\Models\AnalysisType;
use App\Models\DoseRoute; 
use App\Models\InvestigationType;
use App\Models\LevelUnit;
use App\Models\DataType;
use App\Models\StudyConfig;
use App\Models\StudyDesign;
use App\Models\StudyType;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class OtherFunctionController extends Controller
{
    /**Get all meny tables */
    public function AllTables(){
        $Studytype      = StudyType::Where('is_deleted',false)->get();
        $Studydesign    = StudyDesign::Where('is_deleted',false)->get();
        $DataType       = DataType::Where('is_deleted',false)->get();
        $Investigationtype = InvestigationType::Where('is_deleted',false)->get();
        $DoseRoute      = DoseRoute::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->get();
        $studyConfig    = StudyConfig::Where('is_deleted',false)->Where('ownercompany',Auth::user()->company_id)->get();
        $LevelUnit      = LevelUnit::Where('is_deleted',false)->get();
        
        $headers = [
            'Content-Type' => 'application/json',
        ];                
        return response()->json([
            "StudyType"         => StudyTypeResource::collection($Studytype),
            "Studydesign"       => StudyTypeResource::collection($Studydesign),
            "DataType"          => StudyTypeResource::collection($DataType),
            "Investigationtype" => InvestigationTypeResource::collection($Investigationtype),
            "DoseRoute"         => DosageRouteResource::collection($DoseRoute),
            "StudyConfig"       => StudyConfigResource::collection($studyConfig),
            "LevelUnit"         => LevelUnitResources::collection($LevelUnit)

        ], Response::HTTP_OK, $headers = ['Content-Type' => 'application/json']);
    }
}
