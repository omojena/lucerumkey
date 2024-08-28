<?php

namespace App\Http\Controllers;

use App\Models\TargetActivity;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class TargetActivityController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $targetActivity = TargetActivity::all();
        return $targetActivity;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $targetActivity = new TargetActivity();
        $targetActivity->target_activity = $request->target_activity;
        $targetActivity->save();
        return response()->json([
            "menssage" => "ok"
        ],201);
    }

    /**
     * Display the specified resource.
     */
    public function show(TargetActivity $targetActivity)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $targetActivity = TargetActivity::findorfail($request->target_activity);
        $validator = Validator::make($request->all(), [
            'target_activity'   => ['required'],
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }

        if (!$targetActivity) {
            return response()->json([
                "success" => false,
                "msg" => "This model not found"
            ], Response::HTTP_NOT_FOUND);

        }else{

            $targetActivity->target_activity = $request->target_activity;
            $targetActivity->save();
            
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $targetActivity = TargetActivity::findorfail($request->target_activity);
        $targetActivity->is_deleted = true;
        $targetActivity->deleted_at = Carbon::now();
        $targetActivity->save();

        return response()->json([
            "success" => true,
            "TargetAnalysis" => $targetActivity->id,
            "msg"   => "Deleted successfully"
        ], Response::HTTP_OK);
    }
}
