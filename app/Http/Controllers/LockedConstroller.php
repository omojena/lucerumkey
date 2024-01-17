<?php

namespace App\Http\Controllers;

use App\Models\Study;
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
}
