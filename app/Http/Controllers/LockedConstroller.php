<?php

namespace App\Http\Controllers;

use App\Models\Study;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LockedConstroller extends Controller
{
    public function unlockedStudy(){
        $study = Study::all();
        $time = Carbon::now();
        //$min  = $time->diffInMinutes($study->lockedmoment);
        // if ($min > 10 ){
            
        // }
        foreach ($study as $studies) {
            $min  = $time->diffInMinutes($studies->lockedmoment);
            //if ($studies->locked == true && $min > 10) {
            if ($studies->locked == true) {
                $studies->locked = false;
            }
            $studies->save();
            
        }
        return response()->json([
            "studio" => $study,
            //"minutos" =>$min
        ]);
    }

    /**
     * Conocer el estado en el que se encuentra un Study 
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
