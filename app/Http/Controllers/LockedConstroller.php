<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/locked-studies")
 */
use App\Models\Study;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LockedConstroller extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/v1/locked-studies/unlock",
     *     summary="Unlock studies automatically",
     *     description="Automatically unlocks studies that have been locked for more than 10 minutes",
     *     tags={"Locked Studies"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Studies unlocked successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="studio", type="object", description="Last processed study"),
     *             @OA\Property(property="minutos", type="integer", description="Minutes since locked", example=15)
     *         )
     *     )
     * )
     */
    public function unlockedStudy(){
        $study = Study::all();
        $time = Carbon::now();
        //$min  = $time->diffInMinutes($studies->lockedmoment);
        foreach ($study as $studies) {
            $min  = $time->diffInMinutes($studies->lockedmoment);
            if ($studies->locked == true && $min > 10) {
            $studies->locked = false;
            $studies->save();
        }                   
    }
        return response()->json([
                "studio" => $studies,
                "minutos" =>$min
            ]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/locked-studies/{study}/status",
     *     summary="Get study lock status",
     *     description="Check the lock status of a specific study and get information about who locked it",
     *     tags={"Locked Studies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study",
     *         in="path",
     *         description="Study ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study lock status retrieved successfully",
     *         @OA\JsonContent(
     *             oneOf={
     *                 @OA\Schema(
     *                     @OA\Property(property="success", type="boolean", example=true),
     *                     @OA\Property(property="user_id", type="integer", example=1),
     *                     @OA\Property(property="user_name", type="string", example="john_doe"),
     *                     @OA\Property(property="msg", type="string", example="The study has been locked")
     *                 ),
     *                 @OA\Schema(
     *                     @OA\Property(property="success", type="boolean", example=false),
     *                     @OA\Property(property="msg", type="string", example="The study is not locked")
     *                 )
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="msg", type="string", example="This study not found")
     *         )
     *     )
     * )
     */
    public function Status_locked_study_by_id(Request $request){
        $study = Study::find($request->study);
        $user = User::find($study->lockedby);
        if(!$study){
            return response()->json([
                "success" => false,
                "msg" => "This study not found"
            ]);
        }
        if($study->locked == true){
            return response()->json([
                "success" => true,
                "user_id" => $user->id,
                "user_name" => $user->username,
                "msg" => "The study has been locked"
            ],200);
        }else{
            return response()->json([
                "success" => false,
                "msg" => "The study is not locked"
            ],200);
        }
    }
}
